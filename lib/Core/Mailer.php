<?php
declare(strict_types=1);

namespace App\Core;

final class Mailer
{
    public static function send(string $to, string $subject, string $text): bool
    {
        if (Config::get('env') === 'development') {
            file_put_contents(ROOT . '/storage/logs/mail.log', date('c') . " To: $to\nSubject: $subject\n\n$text\n-----\n", FILE_APPEND);
            return true;
        }
        $from = (string) Config::get('mail.from');
        $name = (string) Config::get('mail.from_name', '');
        $headers = [
            'From' => $name !== '' ? sprintf('=?UTF-8?B?%s?= <%s>', base64_encode($name), $from) : $from,
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Transfer-Encoding' => '8bit',
        ];
        return mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $text, $headers, '-f' . $from);
    }
}
