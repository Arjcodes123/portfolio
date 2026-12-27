<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Support\GeoCountry;
use App\Support\Visitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Throwable;

/** The forms on the public pages. No sessions or cookies; a hidden field and a rate limit keep robots down. */
class LeadController extends Controller
{
    public function store(Request $request): Response|RedirectResponse
    {
        $kind = $request->input('kind');
        $check = Validator::make($request->all(), [
            'kind' => ['required', 'in:'.implode(',', array_keys(Lead::KINDS))],
            'name' => ['nullable', 'string', 'max:120'],
            'email' => [$kind === 'updates' ? 'required' : ($kind === 'enquiry' ? 'required_without:phone' : 'nullable'), 'nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/\A[0-9+ ()\-]{7,40}\z/'],
            'service' => ['nullable', 'in:'.implode(',', array_keys(Lead::SERVICES))],
            'message' => [$kind === 'updates' ? 'nullable' : 'required', 'nullable', 'string', 'max:4000'],
            'consent' => [$kind === 'updates' ? 'accepted' : 'nullable'],
            'website' => ['prohibited'], // left empty by people, filled by form robots
        ], [
            'email.required' => 'Add your email address.',
            'email.required_without' => 'Add an email address or a phone number, so I can reply.',
            'message.required' => 'Write a few words first.',
            'consent.accepted' => 'Tick the box so that I may email you.',
            'phone.regex' => 'That phone number does not look right.',
        ]);

        if ($check->fails()) {
            return $this->page(['errors_' => $check->errors()->all()], 422);
        }

        $data = $check->validated();
        $email = isset($data['email']) ? strtolower($data['email']) : null;
        $lead = $kind === 'updates' ? Lead::query()->firstOrNew(['kind' => 'updates', 'email' => $email]) : new Lead(['kind' => $kind]);
        $isNew = ! $lead->exists;

        $lead->fill([
            'name' => $data['name'] ?? null,
            'email' => $email,
            'phone' => $data['phone'] ?? null,
            'service' => $data['service'] ?? null,
            'message' => $data['message'] ?? null,
            'page' => substr((string) parse_url((string) $request->input('page'), PHP_URL_PATH), 0, 190) ?: null,
            'source' => Visitor::tag($request->input('source')),
            'medium' => Visitor::tag($request->input('medium')),
            'campaign' => Visitor::tag($request->input('campaign')),
            'country' => GeoCountry::lookup((string) $request->ip()),
            'device' => Visitor::device((string) $request->userAgent()),
            'consent_at' => $request->boolean('consent') ? now() : null,
        ])->save();

        if ($isNew && $kind !== 'updates') {
            $this->alert($lead);
        }

        return redirect('/thanks?kind='.$kind, 303);
    }

    public function thanks(Request $request): Response
    {
        return $this->page(['errors_' => [], 'kind' => (string) $request->query('kind')]);
    }

    /** A mail that fails must not lose a lead: it is logged, and the lead is in the admin. */
    private function alert(Lead $lead): void
    {
        try {
            Mail::raw(
                Lead::KINDS[$lead->kind].' from '.($lead->name ?: 'someone')."\n\n".$lead->message
                ."\n\nEmail: ".($lead->email ?: '-')."\nPhone: ".($lead->phone ?: '-')."\n\n".url('/admin/leads')."\n",
                function ($m) use ($lead) {
                    $m->to(Visitor::ownerEmail())->subject('arjcodes.com: new '.strtolower(Lead::KINDS[$lead->kind]));
                    if ($lead->email) {
                        $m->replyTo($lead->email);
                    }
                },
            );
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** @param array<string, mixed> $data */
    private function page(array $data, int $status = 200): Response
    {
        return response(view('leads.done', $data + ['kind' => ''])->render(), $status, [
            'Content-Type' => 'text/html; charset=UTF-8', 'Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex',
        ]);
    }
}
