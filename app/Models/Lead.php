<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A person who left their details: an enquiry about work, a sign-up for game news, or a problem report. */
class Lead extends Model
{
    public const KINDS = ['enquiry' => 'Enquiry', 'updates' => 'Game news sign-up', 'feedback' => 'Feedback'];

    public const STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'proposal' => 'Proposal sent', 'won' => 'Won', 'lost' => 'Lost'];

    public const SERVICES = ['website' => 'A new website', 'seo' => 'SEO', 'fix' => 'Fixing or improving a site', 'other' => 'Something else'];

    protected $guarded = [];

    protected $casts = ['consent_at' => 'datetime', 'value' => 'integer'];
}
