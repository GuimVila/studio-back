<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use App\Models\NewsletterSubscriber;

class NewsletterNewResource extends Mailable
{
    public const KIND_RESOURCE = 'resource';
    public const KIND_POEM = 'poem';
    public const KIND_SONG = 'song';

    public const KINDS = [self::KIND_RESOURCE, self::KIND_POEM, self::KIND_SONG];

    // The heading and the button of the mail for each kind of publication
    private const TEXTS = [
        self::KIND_RESOURCE => ['label' => 'Nou recurs publicat', 'button' => 'Llegir recurs'],
        self::KIND_POEM => ['label' => 'Nou poema publicat', 'button' => 'Llegir poema'],
        self::KIND_SONG => ['label' => 'Nova cançó publicada', 'button' => 'Escoltar cançó'],
    ];

    public NewsletterSubscriber $subscriber;
    public array $resource;

    public function __construct(NewsletterSubscriber $subscriber, array $resource)
    {
        $this->subscriber = $subscriber;
        $this->resource = $resource;
    }

    public function build()
    {
        $unsubscribeUrl = rtrim(config('app.url'), '/')
            . '/api/newsletter/unsubscribe/'
            . urlencode($this->subscriber->unsubscribe_token);

        $texts = self::TEXTS[$this->resource['kind'] ?? self::KIND_RESOURCE] ?? self::TEXTS[self::KIND_RESOURCE];

        return $this
            ->subject($texts['label'] . ': ' . $this->resource['title'])
            ->view('newsletter-new-resource')
            ->with([
                'unsubscribeUrl' => $unsubscribeUrl,
                'label' => $texts['label'],
                'button' => $texts['button'],
            ]);
    }
}
