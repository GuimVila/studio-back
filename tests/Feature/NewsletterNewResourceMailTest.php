<?php

namespace Tests\Feature;

use App\Mail\NewsletterNewResource;
use App\Models\NewsletterSubscriber;
use Tests\TestCase;

class NewsletterNewResourceMailTest extends TestCase
{
    public function test_new_resource_mail_contains_resource_button_and_unsubscribe_link(): void
    {
        config(['app.url' => 'https://api.guillemvila.com']);

        $subscriber = new NewsletterSubscriber([
            'unsubscribe_token' => 'unsubscribe123',
        ]);

        $resource = [
            'title' => 'Guia de mescla',
            'excerpt' => 'Una guia practica per millorar les teves mescles.',
            'url' => 'https://guillemvila.com/resources/mescla/guia',
        ];

        $html = (new NewsletterNewResource($subscriber, $resource))->render();

        $this->assertStringContainsString('Nou recurs publicat', $html);
        $this->assertStringContainsString('Guia de mescla', $html);
        $this->assertStringContainsString('Llegir recurs', $html);
        $this->assertStringContainsString('https://guillemvila.com/resources/mescla/guia', $html);
        $this->assertStringContainsString('https://api.guillemvila.com/api/newsletter/unsubscribe/unsubscribe123', $html);
    }

    public function test_poem_mail_keeps_the_lines_and_uses_the_poem_texts(): void
    {
        $subscriber = new NewsletterSubscriber(['unsubscribe_token' => 'unsubscribe123']);

        $mail = new NewsletterNewResource($subscriber, [
            'kind' => 'poem',
            'title' => 'Gener',
            'excerpt' => "Primer vers\nSegon vers <b>",
            'url' => 'https://guillemvila.com/poetry/1',
        ]);

        $html = $mail->render();

        $mail->assertHasSubject('Nou poema publicat: Gener');
        $this->assertStringContainsString('Nou poema publicat', $html);
        $this->assertStringContainsString('Llegir poema', $html);
        $this->assertStringContainsString("Primer vers<br />\nSegon vers &lt;b&gt;", $html);
        $this->assertStringNotContainsString('recurs', $html);
    }

    public function test_song_mail_uses_the_song_texts(): void
    {
        $subscriber = new NewsletterSubscriber(['unsubscribe_token' => 'unsubscribe123']);

        $mail = new NewsletterNewResource($subscriber, [
            'kind' => 'song',
            'title' => 'Una cançó',
            'excerpt' => 'Artista · 2026',
            'url' => 'https://guillemvila.com/music',
        ]);

        $html = $mail->render();

        $mail->assertHasSubject('Nova cançó publicada: Una cançó');
        $this->assertStringContainsString('Escoltar cançó', $html);
        $this->assertStringNotContainsString('recurs', $html);
    }
}
