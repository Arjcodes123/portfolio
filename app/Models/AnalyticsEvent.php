<?php

namespace App\Models;

use Database\Factories\AnalyticsEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One anonymous visitor action: a page view or a click on a contact link or important button.
 * No cookies and no IP are stored; `visitor` is a hash that changes every day.
 */
#[Fillable(['occurred_at', 'name', 'path', 'product', 'placement', 'detail', 'referrer_host', 'device', 'visitor', 'country', 'returning_id', 'suspect', 'suspect_reason', 'source', 'medium', 'campaign'])]
#[WithoutTimestamps]
#[UseFactory(AnalyticsEventFactory::class)]
class AnalyticsEvent extends Model
{
    /** @use HasFactory<AnalyticsEventFactory> */
    use HasFactory;

    public const NAMES = ['page_view', 'cta_click', 'game'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'suspect' => 'boolean'];
    }
}
