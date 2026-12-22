<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Ai\AiException;
use App\Ai\Budget;
use App\Ai\CoverLetter;
use App\Ai\CvTailor;
use App\Core\Auth;
use App\Core\Events;
use App\Core\Input;
use App\Core\Session;
use App\Core\Settings;
use App\Repos\AiDocs as Repo;
use App\Repos\Jobs;
use App\Repos\Profile;

final class AiDocs extends Controller
{
    private const MAX_OFFER = 8000;
    private const MIN_PASTED = 80;

    public function index(): void
    {
        $userId = (int) Auth::id();
        $profile = Profile::load($userId);
        $jobs = Jobs::all($userId);
        $old = Session::get('_old', []);
        $preset = $this->request->int('job');
        $this->view('pages/app/ai-docs', [
            'meta' => ['title' => t('aidocs.title'), 'robots' => 'noindex'],
            'nav' => 'aidocs',
            'hasKey' => Budget::hasKey() && Settings::get('ai.enabled', '1') === '1',
            'hasProfile' => $profile['skills'] !== [] || $profile['experience'] !== [],
            'jobs' => $jobs,
            'form' => $old + [
                'job_id' => in_array($preset, array_map('intval', array_column($jobs, 'id')), true) ? (string) $preset : '',
                'kind' => $this->request->input('kind') === 'cover_letter' ? 'cover_letter' : 'cv_tailor',
            ],
            'docs' => Repo::all($userId),
        ], 'app');
    }

    public function create(): void
    {
        $userId = (int) Auth::id();
        $back = url('/app/prizpusobit');
        $in = $this->request->input(...);
        $kind = Input::oneOf($in('kind'), Repo::KINDS, 'cv_tailor');

        $jobId = $this->request->int('job_id');
        $job = $jobId > 0 ? (Jobs::find($userId, $jobId) ?? $this->notFound()) : null;
        $pasted = (string) Input::longText($this->request->post['offer_text'] ?? '', self::MAX_OFFER);
        if ($job === null && mb_strlen($pasted) < self::MIN_PASTED) {
            $this->back($back, 'error', t('aidocs.err_offer', ['n' => self::MIN_PASTED]));
        }
        $offer = [
            'title' => (string) ($job['title'] ?? Input::text($this->request->post['offer_title'] ?? '', 200) ?? ''),
            'company' => (string) ($job['company'] ?? Input::text($this->request->post['offer_company'] ?? '', 160) ?? ''),
            'text' => mb_substr(trim($pasted . "\n" . ($job['notes'] ?? '')), 0, self::MAX_OFFER),
        ];

        $profile = Profile::load($userId);
        if ($profile['skills'] === [] && $profile['experience'] === []) {
            $this->back($back, 'error', t('aidocs.no_profile'));
        }

        $options = $kind === 'cv_tailor'
            ? ['lang' => Input::oneOf($in('cv_lang'), CvTailor::LANGS, 'cs')]
            : [
                'lang' => Input::oneOf($in('letter_lang'), CoverLetter::LANGS, 'cs'),
                'tone' => Input::oneOf($in('tone'), CoverLetter::TONES, 'friendly'),
                'length' => Input::oneOf($in('length'), CoverLetter::LENGTHS, 'standard'),
            ];

        try {
            if ($kind === 'cv_tailor') {
                Budget::guard($userId, CvTailor::FEATURE, (int) Settings::get('ai.tailor_daily_limit', (string) CvTailor::DAILY_LIMIT));
                set_time_limit(150);
                $output = CvTailor::make($userId, $profile, $offer, $options['lang']);
            } else {
                Budget::guard($userId, CoverLetter::FEATURE, (int) Settings::get('ai.letter_daily_limit', (string) CoverLetter::DAILY_LIMIT));
                set_time_limit(150);
                $output = CoverLetter::make($userId, $profile, $offer, $options['lang'], $options['tone'], $options['length']);
                $output['company'] = $offer['company'];
            }
        } catch (AiException $e) {
            $code = in_array($e->reason, ['off', 'budget', 'limit', 'busy', 'refused'], true) ? $e->reason : 'failed';
            $this->back($back, 'error', t('aidocs.err_' . $code));
        }

        $label = implode(' – ', array_filter([$offer['title'], $offer['company']])) ?: t('aidocs.untitled');
        $id = Repo::create($userId, $kind, $job === null ? null : (int) $job['id'], $label, $offer + $options, $output);
        Events::track('ai_doc_created', ['kind' => $kind]);
        redirect(url('/app/prizpusobit/' . $id));
    }

    public function show(string $id): void
    {
        $userId = (int) Auth::id();
        $doc = Repo::find($userId, (int) $id) ?? $this->notFound();
        $letter = $doc['kind'] === 'cover_letter';
        $this->view($letter ? 'pages/app/ai-letter' : 'pages/app/ai-doc', [
            'meta' => ['title' => $doc['title'], 'robots' => 'noindex, nofollow'],
            'nav' => 'aidocs',
            'doc' => $doc,
            'sender' => Auth::user() ?? [],
        ], $letter ? 'print' : 'app');
    }

    /** The person can correct the letter before printing it. */
    public function update(string $id): void
    {
        $userId = (int) Auth::id();
        $doc = Repo::find($userId, (int) $id) ?? $this->notFound();
        if ($doc['kind'] !== 'cover_letter') {
            $this->notFound();
        }
        $body = (string) Input::longText($this->request->post['body'] ?? '', 6000);
        $paragraphs = array_values(array_filter(array_map('trim', preg_split('/\n\s*\n/', $body) ?: [])));
        if ($paragraphs) {
            Repo::saveOutput($userId, (int) $doc['id'], [
                'subject' => (string) Input::text($this->request->post['subject'] ?? '', 160),
                'greeting' => (string) Input::text($this->request->post['greeting'] ?? '', 120),
                'paragraphs' => array_slice($paragraphs, 0, 8),
                'closing' => (string) Input::text($this->request->post['closing'] ?? '', 80),
            ] + $doc['output']);
            Session::flash('success', t('form.saved'));
        }
        redirect(url('/app/prizpusobit/' . $doc['id']));
    }

    public function delete(string $id): void
    {
        $userId = (int) Auth::id();
        $doc = Repo::find($userId, (int) $id) ?? $this->notFound();
        Repo::delete($userId, (int) $doc['id']);
        Session::flash('success', t('aidocs.deleted'));
        redirect(url('/app/prizpusobit'));
    }
}
