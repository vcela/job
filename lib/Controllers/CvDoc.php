<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Events;
use App\Core\Lang;
use App\Core\Session;
use App\Docs\CvDocument;
use App\Repos\AiDocs;
use App\Repos\Profile;

final class CvDoc extends Controller
{
    public function show(): void
    {
        $userId = (int) Auth::id();
        $data = Profile::load($userId);

        // ?ai={id} shows a tailored version; someone else's id is a 404.
        $query = $this->request->query;
        $aiId = $this->request->int('ai');
        if ($aiId > 0) {
            $ai = AiDocs::find($userId, $aiId);
            if ($ai === null || $ai['kind'] !== 'cv_tailor') {
                $this->notFound();
            }
            $data = CvDocument::tailor($data, $ai['output']);
        }

        $options = CvDocument::options($query, Auth::user() ?? [], $data['profile'], Lang::current());
        if ($aiId > 0 && !isset($query['f'])) {
            $options['lang'] = $ai['output']['lang'] ?? $options['lang'];
            $options['about'] = (string) ($ai['output']['summary'] ?? '');
        }
        $options['ai'] = $aiId > 0 ? $aiId : null;
        $photo = \App\Repos\PublicProfile::avatarUrl($data['profile']['avatar'] ?? null);
        $doc = CvDocument::build($options, $data, CvDocument::offerText($userId, $options['offer']), $photo);

        if (isset($this->request->query['f'])) {
            Events::track('cv_document_viewed', ['variant' => $options['v'], 'tailored' => $options['offer'] !== '']);
        }
        $this->view('pages/app/cv-doc', [
            'meta' => ['title' => ($options['name'] !== '' ? $options['name'] . ' – ' : '') . CvDocument::label($options['lang'], 'title_' . $options['v']), 'robots' => 'noindex, nofollow'],
            'opt' => $options,
            'doc' => $doc,
            'offers' => CvDocument::offers($userId),
            'hasPhoto' => $photo !== null,
            'empty' => $data['skills'] === [] && $data['languages'] === [] && $data['interests'] === [],
        ], 'print');
    }
}
