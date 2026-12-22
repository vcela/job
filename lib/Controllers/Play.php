<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Events;
use App\Core\RateLimit;
use App\Core\Session;
use App\Guide\Quizzes;
use App\Play\Journey;
use App\Play\OgImage;
use App\Play\Share;
use App\Play\Test;
use App\Repos\Ikigai;

/** Public career-type test, shareable result cards and their images. */
final class Play extends Controller
{
    public function test(): void
    {
        $def = Quizzes::def('discover');
        $error = false;
        $answers = [];
        if ($this->request->isPost()) {
            $clean = Quizzes::clean('discover', $this->request->post);
            if ($clean !== null) {
                Test::store($clean);
                Events::track('test_done');
                if (Auth::check()) {
                    Test::claim((int) Auth::id());
                    redirect(url('/app/dotazniky/discover') . '#vysledek');
                }
                redirect(url('/test/vysledek'));
            }
            $error = true;
            $answers = (array) ($this->request->post['a'] ?? []);
        }
        $this->view('pages/test', [
            'crumb' => t('test.crumb'),
            'meta' => ['title' => t('test.meta_title'), 'description' => t('test.meta_desc'), 'canonical' => abs_url('/test'), 'alternates' => true],
            'def' => $def,
            'answers' => $answers,
            'error' => $error,
        ]);
    }

    public function result(): void
    {
        $t = Test::current();
        if ($t === null) {
            redirect(url('/test'));
        }
        $this->view('pages/test-result', [
            'meta' => ['title' => t('test.result_title'), 'robots' => 'noindex'],
            'result' => $t['result'],
            'fits' => Test::fits($t['result']['scores']),
        ]);
    }

    public function shareTest(): void
    {
        $t = Test::current();
        if ($t === null || !RateLimit::hit('share', session_id(), 10, 3600)) {
            redirect(url('/test'));
        }
        $token = Share::create(Auth::id() ? (int) Auth::id() : null, 'type', ['scores' => $t['result']['scores'], 'code' => $t['result']['code']]);
        Events::track('share_created', ['kind' => 'type']);
        redirect(url('/s/' . $token));
    }

    /** Signed-in sharing: type (discover result), ikigai map or journey. */
    public function share(): void
    {
        $userId = (int) Auth::id();
        $kind = in_array($this->request->input('kind'), Share::KINDS, true) ? $this->request->input('kind') : null;
        if ($kind === null || !RateLimit::hit('share', (string) $userId, 20, 3600)) {
            redirect(url('/app'));
        }
        $name = $this->request->input('with_name') === '1' ? trim(explode(' ', (string) (Auth::user()['name'] ?? ''))[0]) : '';
        $payload = ['name' => mb_substr($name, 0, 40)];
        if ($kind === 'type') {
            $r = Quizzes::all($userId)['discover']['result'] ?? null;
            if ($r === null) {
                redirect(url('/app/dotazniky/discover'));
            }
            $payload += ['scores' => $r['scores'], 'code' => $r['code']];
        } elseif ($kind === 'ikigai') {
            $ik = Ikigai::load($userId);
            $payload['levels'] = Ikigai::levels($ik);
            if ($this->request->input('with_items') === '1') {
                foreach (Ikigai::CIRCLES as $c) {
                    $payload['items'][$c] = array_slice(array_map(static fn($v) => mb_substr((string) $v, 0, 40), $ik[$c]), 0, 3);
                }
            }
        } else {
            $j = Journey::load($userId);
            $payload += ['earned' => $j['earned'], 'total' => $j['total'], 'streak' => $j['streak'], 'badges' => array_keys(array_filter($j['badges']))];
        }
        $token = Share::create($userId, $kind, $payload);
        Events::track('share_created', ['kind' => $kind]);
        redirect(url('/s/' . $token));
    }

    public function show(string $token): void
    {
        $s = Share::find($token) ?? $this->notFound();
        $own = Auth::id() && (int) $s['user_id'] === (int) Auth::id();
        if (!$own) {
            Share::seen((int) $s['id']);
        }
        [$eyebrow, $title] = $this->headline($s);
        $this->view('pages/share', [
            'meta' => [
                'title' => $title . ' · ' . t('brand.name'),
                'description' => t('share.meta_desc'),
                'robots' => 'noindex, follow',
                'canonical' => abs_url('/s/' . $token),
                'image' => abs_url('/s/' . $token . '/obrazek.png', 'cs'),
            ],
            's' => $s,
            'own' => $own,
            'eyebrow' => $eyebrow,
            'headline' => $title,
            'fits' => $s['kind'] === 'type' ? Test::fits($s['payload']['scores'] ?? []) : [],
        ]);
    }

    public function image(string $token): void
    {
        $s = Share::find($token) ?? $this->notFound();
        $file = OgImage::path($token);
        if (!is_file($file)) {
            [$eyebrow, $title] = $this->headline($s);
            $p = $s['payload'];
            $bars = [];
            $level = 0;
            if ($s['kind'] === 'type') {
                foreach (array_slice($p['scores'] ?? [], 0, 4, true) as $letter => $v) {
                    $bars[] = [Quizzes::typeName((string) $letter), (int) $v];
                }
                $level = min(4, count(array_filter($p['scores'] ?? [], static fn($v) => $v >= 50)));
            } elseif ($s['kind'] === 'ikigai') {
                foreach ($p['levels'] ?? [] as $c => $v) {
                    $bars[] = [t('ikigai.' . $c . '_t'), (int) round($v / 3 * 100)];
                }
                $level = count(array_filter($p['levels'] ?? []));
            } else {
                $level = min(4, intdiv((int) ($p['earned'] ?? 0), 3));
            }
            @mkdir(dirname($file), 0775, true);
            file_put_contents($file, OgImage::render($eyebrow, $title, t('share.og_footer'), $bars, $level));
        }
        header('Content-Type: image/png');
        header('Cache-Control: public, max-age=86400');
        readfile($file);
    }

    public function delete(string $token): void
    {
        Session::flash(Share::delete((int) Auth::id(), $token) ? 'success' : 'error', t('share.deleted'));
        redirect(url('/app'));
    }

    /** @return array{0:string,1:string} eyebrow and headline in the current language */
    private function headline(array $s): array
    {
        $p = $s['payload'];
        $who = ($p['name'] ?? '') !== '' ? $p['name'] : null;
        return match ($s['kind']) {
            'type' => [
                $who ? t('share.type_eyebrow_n', ['name' => $who]) : t('share.type_eyebrow'),
                implode(' + ', array_map([Quizzes::class, 'typeName'], str_split(substr((string) ($p['code'] ?? 'A'), 0, 2)))),
            ],
            'ikigai' => [$who ? t('share.ikigai_eyebrow_n', ['name' => $who]) : t('share.ikigai_eyebrow'), t('share.ikigai_title', ['n' => count(array_filter($p['levels'] ?? []))])],
            default => [$who ? t('share.journey_eyebrow_n', ['name' => $who]) : t('share.journey_eyebrow'), t('share.journey_title', ['n' => (int) ($p['earned'] ?? 0), 'total' => (int) ($p['total'] ?? 12)])],
        };
    }
}
