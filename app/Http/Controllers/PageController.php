<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\Page;
use App\Models\Setting;
use App\Models\SizeChart;
use App\Services\InboxService;
use App\Support\ContactDetails;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function sizeGuide(): View
    {
        return view('pages.size-guide', [
            'page' => Page::findBySlug('size-guide'),
            'charts' => SizeChart::query()->where('is_active', true)->get(),
        ]);
    }

    public function about(): View
    {
        return view('pages.about', [
            'page' => Page::findBySlug('about'),
        ]);
    }

    public function contact(): View
    {
        return view('pages.contact', [
            'page' => Page::findBySlug('contact'),
            'settings' => Setting::group('general'),
        ]);
    }

    public function faq(): View
    {
        $page = Page::findBySlug('faq');
        abort_unless($page && $page->is_published, 404);

        return view('pages.faq', ['page' => $page]);
    }

    public function wholesale(): View
    {
        return view('pages.wholesale', [
            'page' => Page::findBySlug('wholesale'),
        ]);
    }

    public function contactSubmit(Request $request, InboxService $inbox): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'contact' => ['required', 'string', 'max:120', $this->emailOrMobileRule()],
            'order_id' => ['nullable', 'string', 'max:40'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $inbox->received(ContactMessage::query()->create($validated + ['type' => ContactMessage::TYPE_CONTACT]));

        return back()->with('status', __('Thank you. Our team will reply soon.'));
    }

    public function wholesaleSubmit(Request $request, InboxService $inbox): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'contact' => ['required', 'string', 'max:120', $this->emailOrMobileRule()],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $inbox->received(ContactMessage::query()->create($validated + ['type' => ContactMessage::TYPE_WHOLESALE]));

        return back()->with('status', __('Thank you. Our team will reply soon.'));
    }

    protected function emailOrMobileRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! ContactDetails::isValid((string) $value)) {
                $fail(__('Enter an email address or a Bangladesh mobile number (01XXXXXXXXX).'));
            }
        };
    }

    public function show(string $slug): View|RedirectResponse
    {
        $builtIn = ['home' => '/', 'about' => '/about', 'contact' => '/contact', 'faq' => '/faq', 'wholesale' => '/wholesale', 'size-guide' => '/size-guide'];
        if (isset($builtIn[$slug])) {
            return redirect($builtIn[$slug], 301);
        }
        if (str_starts_with($slug, 'policy-')) {
            return redirect()->route('policies.show', substr($slug, 7), 301);
        }

        $page = Page::findBySlug($slug);
        abort_unless($page && $page->is_published, 404);

        return view('pages.custom', ['page' => $page]);
    }

    public function policy(string $slug): View
    {
        $page = Page::findBySlug('policy-'.$slug);

        $fallback = [
            'delivery-returns' => [
                'title' => 'Delivery, Exchange & Open-Box Policy',
                'toc' => [
                    'Shipping Rates' => 'shipping-rates',
                    'Cash on Delivery' => 'cod',
                    'Open-Box Inspection' => 'open-box',
                    'Exchanges' => 'exchanges',
                    'Returns' => 'returns',
                ],
            ],
            'privacy' => [
                'title' => 'Privacy Policy',
                'toc' => [
                    'Information We Collect' => 'collect',
                    'How We Use Data' => 'use',
                    'Sharing' => 'sharing',
                    'Your Rights' => 'rights',
                ],
            ],
            'terms' => [
                'title' => 'Terms & Conditions',
                'toc' => [
                    'Orders' => 'orders',
                    'Custom Stitching' => 'stitching',
                    'Pricing' => 'pricing',
                    'Liability' => 'liability',
                ],
            ],
        ];

        abort_unless(isset($fallback[$slug]), 404);

        return view('pages.policy', [
            'slug' => $slug,
            'title' => $page?->title ?? $fallback[$slug]['title'],
            'toc' => $fallback[$slug]['toc'],
            'page' => $page,
        ]);
    }
}
