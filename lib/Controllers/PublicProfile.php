<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Db;
use App\Core\Events;
use App\Core\Input;
use App\Core\Lang;
use App\Core\Mailer;
use App\Core\Qr;
use App\Core\RateLimit;
use App\Core\Session;
use App\Radar\Radar;
use App\Repos\Ikigai;
use App\Repos\Profile;
use App\Repos\PublicProfile as Repo;

final class PublicProfile extends Controller
{
    private const MIN_FILL_SECONDS = 3;
    private const MAX_FILL_SECONDS = 7200;

    // Owner side ------------------------------------------------------------

    public function edit(): void
    {
        $userId = (int) Auth::id();
        if ($this->request->isPost()) {
            $this->save($userId);
        }
        $pp = Repo::forUser($userId);
        $name = (string) (Auth::user()['name'] ?? '');
        $nick = $pp['nick'] ?? Repo::suggestNick($name, $userId);
        $link = abs_url('/u/' . $nick);
        $errors = Session::get('_pub_errors', []);
        Session::forget('_pub_errors');

        $this->view('pages/app/public-profile', [
            'meta' => ['title' => t('pub.title'), 'robots' => 'noindex'],
            'nav' => 'profile',
            'pp' => $pp,
            'nick' => $nick,
            'name' => $name,
            'old' => Session::get('_old', []),
            'errors' => is_array($errors) ? $errors : [],
            'avatar' => Repo::avatarUrl(Repo::avatar($userId)),
            'items' => Repo::items($userId),
            'messages' => Repo::messages($userId),
            'link' => $link,
            'qr' => $pp ? Qr::svg($link, t('pub.qr_label', ['url' => $link])) : null,
            'ikigaiDone' => Ikigai::load($userId)['completed_at'] !== null,
        ], 'app');
    }

    private function save(int $userId): never
    {
        $post = $this->request->post;
        $to = url('/app/verejny-profil');
        $action = (string) ($post['action'] ?? 'save');

        if ($action === 'remove_avatar') {
            Repo::removeAvatar($userId);
            Session::flash('success', t('pub.avatar_removed'));
            redirect($to . '#foto');
        }
        if ($action === 'avatar') {
            $file = $this->request->files['avatar'] ?? null;
            if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                $this->back($to . '#foto', 'error', t('pub.err_no_file'));
            }
            try {
                Repo::storeAvatar($userId, $file);
            } catch (\RuntimeException $e) {
                $this->back($to . '#foto', 'error', t('pub.err_image', ['msg' => $e->getMessage()]));
            }
            Session::flash('success', t('pub.avatar_saved'));
            redirect($to . '#foto');
        }

        $before = Repo::forUser($userId);
        $nick = strtolower(trim((string) ($post['nick'] ?? '')));
        $enabled = ($post['enabled'] ?? '') === '1';
        $errors = [];
        if (($err = Repo::nickError($nick, $userId)) !== null) {
            $errors['nick'] = $err;
        }
        $pick = static fn(mixed $v, array $allowed): array => array_values(array_intersect($allowed, is_array($v) ? $v : []));
        $f = [
            'nick' => $nick,
            'enabled' => $enabled,
            'indexable' => ($post['indexable'] ?? '') === '1',
            'display_name' => Input::text($post['display_name'] ?? '', 80) ?? Input::text(Auth::user()['name'] ?? '', 80),
            'intro' => Input::longText($post['intro'] ?? '', 600),
            'dream' => Input::longText($post['dream'] ?? '', 1000),
            'help_with' => Input::longText($post['help_with'] ?? '', 600),
            'open_to' => $pick($post['open_to'] ?? [], Repo::OPEN_TO),
            'sections' => $pick($post['sections'] ?? [], Repo::SECTIONS),
        ];
        if ($enabled && $f['display_name'] === null) {
            $errors['display_name'] = 'pub.err_name';
        }
        if ($errors) {
            Session::set('_pub_errors', $errors);
            $this->back($to . '#nastaveni', 'error', t(reset($errors)));
        }
        Repo::save($userId, $f);
        if ($enabled && !($before['enabled'] ?? false)) {
            Events::track('public_profile_on');
        }
        Session::flash('success', $enabled ? t('pub.saved_on') : t('pub.saved_off'));
        redirect($to);
    }

    public function addItem(): void
    {
        $userId = (int) Auth::id();
        $post = $this->request->post;
        $to = url('/app/verejny-profil') . '#portfolio';
        if (Repo::countItems($userId) >= Repo::MAX_ITEMS) {
            $this->back($to, 'error', t('pub.err_max', ['n' => Repo::MAX_ITEMS]));
        }
        $kind = Input::oneOf($post['kind'] ?? '', Repo::KINDS, 'project');
        $title = Input::text($post['title'] ?? '', 120);
        $url = Input::url($post['url'] ?? '');
        $file = $this->request->files['image'] ?? null;
        $hasFile = is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($title === null) {
            $this->back($to, 'error', t('pub.err_title'));
        }
        if (in_array($kind, ['video', 'link'], true) && $url === null) {
            $this->back($to, 'error', t('pub.err_url'));
        }
        if ($kind === 'photo' && !$hasFile) {
            $this->back($to, 'error', t('pub.err_no_file'));
        }
        $image = null;
        if ($hasFile && in_array($kind, ['photo', 'project'], true)) {
            try {
                $image = Repo::storePortfolioImage($file);
            } catch (\RuntimeException $e) {
                $this->back($to, 'error', t('pub.err_image', ['msg' => $e->getMessage()]));
            }
        }
        Repo::addItem($userId, [
            'kind' => $kind,
            'title' => $title,
            'note' => Input::longText($post['note'] ?? '', 500),
            'level' => Input::oneOf($post['level'] ?? '', Repo::LEVELS, 'pro'),
            'image' => $image,
            'url' => $kind === 'photo' ? null : $url,
        ]);
        $msg = $kind === 'video' && $url !== null && Repo::embedUrl($url) === null ? t('pub.item_added_link') : t('pub.item_added');
        Session::flash('success', $msg);
        redirect($to);
    }

    public function moveItem(string $id): void
    {
        Repo::moveItem((int) Auth::id(), (int) $id, $this->request->input('dir') === 'up' ? -1 : 1);
        redirect(url('/app/verejny-profil') . '#portfolio');
    }

    public function deleteItem(string $id): void
    {
        if (Repo::deleteItem((int) Auth::id(), (int) $id)) {
            Session::flash('success', t('pub.item_deleted'));
        }
        redirect(url('/app/verejny-profil') . '#portfolio');
    }

    public function deleteMessage(string $id): void
    {
        if (Repo::deleteMessage((int) Auth::id(), (int) $id)) {
            Session::flash('success', t('pub.msg_deleted'));
        }
        redirect(url('/app/verejny-profil') . '#zpravy');
    }

    // Public side -----------------------------------------------------------

    public function show(string $nick): void
    {
        $pp = Repo::findPublic($nick);
        $preview = false;
        if ($pp === null) {
            $pp = Repo::findByNick($nick);
            $mine = $pp !== null && ((int) $pp['user_id'] === Auth::id() || Auth::isAdmin());
            if (!$mine) {
                $this->notFound();
            }
            $preview = true;
        }
        $userId = (int) $pp['user_id'];
        $profile = Profile::load($userId);
        $ik = Ikigai::load($userId);
        $hasIkigai = (bool) array_filter(array_map(static fn(string $c): int => count($ik[$c]), Ikigai::CIRCLES));
        $avatar = Repo::avatarUrl($profile['profile']['avatar'] ?? null);
        $name = (string) ($pp['display_name'] ?: Db::value('SELECT name FROM users WHERE id = ?', [$userId]));
        $slug = $profile['profile']['radar_slug'] ?? null;
        $canonical = abs_url('/u/' . $pp['nick'], 'cs');
        $description = $pp['intro'] ? mb_substr(preg_replace('/\s+/u', ' ', $pp['intro']) ?? '', 0, 160) : t('pub.meta_description', ['name' => $name]);

        $person = ['@type' => 'Person', 'name' => $name];
        if ($pp['intro']) {
            $person['description'] = $pp['intro'];
        }
        if ($avatar) {
            $person['image'] = rtrim((string) \App\Core\Config::get('base_url', ''), '/') . $avatar;
        }
        if (!empty($profile['profile']['headline'])) {
            $person['jobTitle'] = $profile['profile']['headline'];
        }
        $skills = array_column($profile['skills'], 'name');
        if ($skills) {
            $person['knowsAbout'] = $skills;
        }

        $this->view('pages/public-profile', [
            'meta' => [
                'title' => t('pub.page_title', ['name' => $name]),
                'description' => $description,
                'canonical' => $canonical,
                'type' => 'profile',
                'robots' => !$preview && $pp['indexable'] ? null : 'noindex, nofollow',
            ],
            'jsonLd' => $preview ? null : [
                '@context' => 'https://schema.org',
                '@type' => 'ProfilePage',
                'url' => $canonical,
                'dateModified' => gmdate('c', strtotime($pp['updated_at'] . ' UTC') ?: time()),
                'mainEntity' => $person,
            ],
            'bodyClass' => 'pub-body',
            'pp' => $pp,
            'preview' => $preview,
            'name' => $name,
            'avatar' => $avatar,
            'profile' => $profile,
            'ik' => $ik,
            'hasIkigai' => $hasIkigai,
            'levels' => Ikigai::levels($ik),
            'profession' => $slug ? Radar::find($slug) : null,
            'items' => in_array('portfolio', $pp['sections'], true) ? Repo::items($userId) : [],
            'formToken' => $this->formToken($pp['nick']),
            'old' => Session::get('_old', []),
        ]);
    }

    public function contact(string $nick): void
    {
        $pp = Repo::findPublic($nick) ?? $this->notFound();
        $post = $this->request->post;
        $to = url('/u/' . $pp['nick']) . '#kontakt';
        if (!$this->humanCheck($pp['nick'])) {
            $this->back($to, 'error', t('pub.err_bot'));
        }
        $fromName = Input::text($post['from_name'] ?? '', 80);
        $fromEmail = Input::email($post['from_email'] ?? '');
        $body = Input::longText($post['body'] ?? '', 3000);
        if ($fromName === null || $fromEmail === null || $body === null || mb_strlen($body) < 10) {
            $this->back($to, 'error', t('pub.err_contact'));
        }
        if (!RateLimit::hit('pub_msg_nick', $pp['nick'], 10, 3600) || !RateLimit::hit('pub_msg_sess', session_id(), 3, 900)) {
            $this->back($to, 'error', t('pub.err_rate'));
        }
        $userId = (int) $pp['user_id'];
        Repo::addMessage($userId, $fromName, $fromEmail, $body);
        $owner = Db::one('SELECT email, locale FROM users WHERE id = ? AND deleted_at IS NULL', [$userId]);
        if ($owner) {
            $current = Lang::current();
            Lang::set((string) $owner['locale']);
            Mailer::send(
                (string) $owner['email'],
                t('pub.mail_subject', ['name' => $fromName]),
                t('pub.mail_body', ['name' => $fromName, 'email' => $fromEmail, 'body' => $body, 'inbox' => abs_url('/app/verejny-profil') . '#zpravy'])
            );
            Lang::set($current);
        }
        Session::forget('_old');
        Session::flash('success', t('pub.sent'));
        redirect($to);
    }

    public function report(string $nick): void
    {
        $pp = Repo::findPublic($nick) ?? $this->notFound();
        $to = url('/u/' . $pp['nick']) . '#nahlasit';
        if (!$this->humanCheck($pp['nick'])) {
            $this->back($to, 'error', t('pub.err_bot'));
        }
        $reason = Input::longText($this->request->post['reason'] ?? '', 1000);
        if ($reason === null || mb_strlen($reason) < 5) {
            $this->back($to, 'error', t('pub.err_reason'));
        }
        if (!RateLimit::hit('pub_report_nick', $pp['nick'], 20, 86400) || !RateLimit::hit('pub_report_sess', session_id(), 3, 3600)) {
            $this->back($to, 'error', t('pub.err_rate'));
        }
        Repo::addReport((int) $pp['user_id'], $reason);
        Session::flash('success', t('pub.reported'));
        redirect($to);
    }

    private function formToken(string $nick): string
    {
        $ts = (string) time();
        return $ts . '.' . hash_hmac('sha256', 'pub|' . $nick . '|' . $ts, Csrf::token());
    }

    /** Honeypot must stay empty and the form must have been open for a few seconds. */
    private function humanCheck(string $nick): bool
    {
        if (($this->request->post['website'] ?? '') !== '') {
            return false;
        }
        $parts = explode('.', (string) ($this->request->post['t'] ?? ''), 2);
        if (count($parts) !== 2 || !ctype_digit($parts[0])) {
            return false;
        }
        $age = time() - (int) $parts[0];
        $expected = hash_hmac('sha256', 'pub|' . $nick . '|' . $parts[0], Csrf::token());
        return hash_equals($expected, $parts[1]) && $age >= self::MIN_FILL_SECONDS && $age <= self::MAX_FILL_SECONDS;
    }
}
