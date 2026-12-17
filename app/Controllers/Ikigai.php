<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Events;
use App\Repos\Ikigai as IkigaiRepo;
use App\Repos\Profile as ProfileRepo;

final class Ikigai extends Controller
{
    public function index(): void
    {
        $data = IkigaiRepo::load((int) Auth::id());
        if ($data['completed_at'] === null) {
            $this->view('pages/app/ikigai-intro', [
                'meta' => ['title' => t('ikigai.title'), 'robots' => 'noindex'],
                'nav' => 'ikigai',
                'ik' => $data,
            ], 'app');
            return;
        }
        $this->view('pages/app/ikigai-map', [
            'meta' => ['title' => t('ikigai.title'), 'robots' => 'noindex'],
            'nav' => 'ikigai',
            'ik' => $data,
            'levels' => IkigaiRepo::levels($data),
            'insights' => IkigaiRepo::insights($data),
        ], 'app');
    }

    public function step(string $n): void
    {
        $step = (int) $n;
        if ($step < 1 || $step > IkigaiRepo::STEPS || (string) $step !== $n) {
            $this->notFound();
        }
        $userId = (int) Auth::id();
        if ($this->request->isPost()) {
            if ($step < IkigaiRepo::STEPS) {
                IkigaiRepo::saveCircle($userId, $step, IkigaiRepo::items($this->request->post['items'] ?? ''));
                if ($step === 1) {
                    Events::track('ikigai_started');
                }
            } else {
                $first = IkigaiRepo::load($userId)['completed_at'] === null;
                IkigaiRepo::saveReflections($userId, (array) ($this->request->post['reflections'] ?? []));
                if ($first) {
                    Events::track('ikigai_completed');
                }
            }
            $back = ($this->request->post['go'] ?? '') === 'back';
            if ($step === IkigaiRepo::STEPS && !$back) {
                redirect(url('/app/ikigai'));
            }
            redirect(url('/app/ikigai/krok/' . max(1, $back ? $step - 1 : $step + 1)));
        }

        $data = IkigaiRepo::load($userId);
        $this->view('pages/app/ikigai-step', [
            'meta' => ['title' => t('ikigai.step_title', ['n' => $step, 'total' => IkigaiRepo::STEPS]) . ' · ' . t('ikigai.title'), 'robots' => 'noindex'],
            'nav' => 'ikigai',
            'step' => $step,
            'circle' => IkigaiRepo::CIRCLES[$step] ?? null,
            'ik' => $data,
            'suggestions' => $this->suggestions($userId, IkigaiRepo::CIRCLES[$step] ?? ''),
        ], 'app');
    }

    /** Ideas from the profile, so nobody starts from an empty page. */
    private function suggestions(int $userId, string $circle): array
    {
        $profile = ProfileRepo::load($userId);
        return match ($circle) {
            'love' => array_column($profile['interests'], 'name'),
            'good_at' => array_column($profile['skills'], 'name'),
            default => [],
        };
    }
}
