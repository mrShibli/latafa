<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\PageSection;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Upserts admin-editable page meta + section copy for Latafa brand pages.
 * Safe to re-run; does not wipe custom sections outside the keys it touches.
 */
class PageBrandContentSeeder extends Seeder
{
    public function run(): void
    {
        Setting::setMany('seo', [
            'default_meta_title' => 'Premium ethnic and festive fashion for women',
            'default_meta_title_bn' => 'প্রিমিয়াম উইমেনস এথনিক ও ফেস্টিভ ফ্যাশন',
            'default_meta_description' => 'Latafa is a Bangladesh-designed ethnic and festive fashion brand for women. Design, fabric quality, and fair price in balance.',
            'default_meta_description_bn' => 'লাতাফা বাংলাদেশে ডিজাইন করা উইমেনস এথনিক ও ফেস্টিভ ফ্যাশন ব্র্যান্ড। ডিজাইন, ফ্যাব্রিক ও ন্যায্য দামের ভারসাম্য।',
            'organization_name' => 'Latafa',
            'head_scripts' => $this->cleanScripts((string) Setting::getValue('seo', 'head_scripts', '')),
            'body_scripts' => $this->cleanScripts((string) Setting::getValue('seo', 'body_scripts', '')),
        ]);

        foreach ($this->pages() as $slug => $data) {
            $sections = $data['sections'] ?? [];
            unset($data['sections']);

            $page = Page::query()->updateOrCreate(
                ['slug' => $slug],
                array_merge([
                    'is_published' => true,
                    'robots_index' => true,
                    'robots_follow' => true,
                ], $data)
            );

            $sort = 1;
            foreach ($sections as $key => $content) {
                PageSection::query()->updateOrCreate(
                    ['page_id' => $page->getKey(), 'key' => $key],
                    [
                        'type' => $key,
                        'sort_order' => $sort++,
                        'is_visible' => true,
                        'content' => $content,
                    ]
                );
            }
        }
    }

    private function cleanScripts(string $value): string
    {
        $trimmed = trim($value);

        if ($trimmed === '' || str_contains($trimmed, 'demo head script') || str_contains($trimmed, 'demo body script')) {
            return '';
        }

        return $value;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function pages(): array
    {
        return [
            'home' => [
                'title' => 'Home',
                'title_bn' => 'হোম',
                'meta_title' => 'Premium ethnic and festive fashion for women',
                'meta_title_bn' => 'প্রিমিয়াম উইমেনস এথনিক ও ফেস্টিভ ফ্যাশন',
                'meta_description' => 'Shop Latafa ethnic and festive wear designed in Bangladesh. Premium fabrics, thoughtful silhouettes, and fair pricing.',
                'meta_description_bn' => 'বাংলাদেশে ডিজাইন করা লাতাফা এথনিক ও ফেস্টিভ ওয়্যার। প্রিমিয়াম ফ্যাব্রিক, কেয়ারফুল সিলুয়েট ও ন্যায্য দাম।',
                'sections' => [
                    'hero' => [
                        'eyebrow' => 'Womens fashion · Designed in Bangladesh',
                        'eyebrow_bn' => 'উইমেনস ফ্যাশন · বাংলাদেশে ডিজাইন',
                        'title' => 'LATAFA',
                        'title_bn' => 'LATAFA',
                        'subtitle' => 'Elegant ethnic and festive wear. Design, fabric, and price held in balance.',
                        'subtitle_bn' => 'এলিগ্যান্ট এথনিক ও ফেস্টিভ ওয়্যার। ডিজাইন, ফ্যাব্রিক আর দামের ভারসাম্য।',
                        'cta_label' => 'Explore the Edit',
                        'cta_label_bn' => 'এডিট দেখুন',
                        'cta_url' => '/collections/festive-edit',
                        'images' => [
                            ['image' => '/images/lookbook/hero.webp', 'alt' => 'Latafa festive wear', 'alt_bn' => 'লাতাফা ফেস্টিভ ওয়্যার'],
                        ],
                        'crossfade' => false,
                        'interval' => 6,
                        'fade' => 1.2,
                    ],
                    'lookbook' => [
                        'title' => 'Featured pieces',
                        'title_bn' => 'নির্বাচিত পিস',
                        'subtitle' => 'Pieces chosen for silhouette, fabric hand-feel, and occasion.',
                        'subtitle_bn' => 'সিলুয়েট, ফ্যাব্রিক আর উপলক্ষ মাথায় রেখে বেছে নেওয়া পিস।',
                    ],
                ],
            ],
            'about' => [
                'title' => 'About Latafa',
                'title_bn' => 'লাতাফা সম্পর্কে',
                'meta_title' => 'About Latafa',
                'meta_title_bn' => 'লাতাফা সম্পর্কে',
                'meta_description' => 'Latafa designs premium ethnic and festive collections in Bangladesh — distinct design, honest fabric, fair price.',
                'meta_description_bn' => 'লাতাফা বাংলাদেশে প্রিমিয়াম এথনিক ও ফেস্টিভ কালেকশন ডিজাইন করে — স্বতন্ত্র ডিজাইন, মানসম্মত ফ্যাব্রিক, ন্যায্য দাম।',
                'sections' => [
                    'manifesto' => [
                        'eyebrow' => 'Who we are',
                        'eyebrow_bn' => 'আমাদের পরিচয়',
                        'title' => 'Distinct design, honest fabric, fair price.',
                        'title_bn' => 'স্বতন্ত্র ডিজাইন, মানসম্মত ফ্যাব্রিক, ন্যায্য দাম।',
                        'body' => 'Latafa is a fashion brand for women. We design, source, and make premium ethnic and festive collections in Bangladesh.',
                        'body_bn' => 'লাতাফা একটি উইমেনস ফ্যাশন ব্র্যান্ড। আমরা বাংলাদেশেই ডিজাইন, সোর্সিং ও তৈরির মাধ্যমে প্রিমিয়াম এথনিক ও ফেস্টিভ কালেকশন গড়ে তুলি।',
                    ],
                ],
            ],
            'contact' => [
                'title' => 'Contact',
                'title_bn' => 'যোগাযোগ',
                'meta_title' => 'Contact & Concierge',
                'meta_title_bn' => 'যোগাযোগ ও কনসিয়ার্জ',
                'meta_description' => 'WhatsApp concierge, customer care, and studio hours for Latafa Bangladesh.',
                'meta_description_bn' => 'লাতাফা বাংলাদেশের হোয়াটসঅ্যাপ কনসিয়ার্জ, কাস্টমার কেয়ার ও স্টুডিও সময়।',
                'sections' => [
                    'intro' => [
                        'eyebrow' => 'Client care',
                        'eyebrow_bn' => 'ক্লায়েন্ট কেয়ার',
                        'title' => 'Ask before you buy, and after.',
                        'title_bn' => 'কেনার আগেও, পরেও জিজ্ঞাসা করুন।',
                        'body' => 'Fabric details, stitching help, or order support. We reply within one business day.',
                        'body_bn' => 'ফ্যাব্রিক, স্টিচিং বা অর্ডার সাপোর্ট। এক কর্মদিবসের মধ্যে জবাব দিই।',
                    ],
                ],
            ],
            'size-guide' => [
                'title' => 'Size Guide',
                'title_bn' => 'সাইজ গাইড',
                'meta_title' => 'Size Guide & Custom Stitching',
                'meta_title_bn' => 'সাইজ গাইড ও কাস্টম স্টিচিং',
                'meta_description' => 'Latafa size chart and custom stitching guide for ethnic wear in Bangladesh.',
                'meta_description_bn' => 'লাতাফা সাইজ চার্ট ও কাস্টম স্টিচিং গাইড।',
                'sections' => [
                    'intro' => [
                        'eyebrow' => 'Fit guide',
                        'eyebrow_bn' => 'ফিট গাইড',
                        'title' => 'Size Guide',
                        'title_bn' => 'সাইজ গাইড',
                        'body' => 'Measure once, stitch with confidence. Use the chart below or ask our atelier for custom stitching.',
                        'body_bn' => 'একবার মাপ নিন, আত্মবিশ্বাসে স্টিচ করুন। নিচের চার্ট ব্যবহার করুন অথবা কাস্টম স্টিচিংয়ের জন্য আমাদের অ্যাটেলিয়েকে জিজ্ঞাসা করুন।',
                    ],
                ],
            ],
            'faq' => [
                'title' => 'FAQ',
                'title_bn' => 'প্রশ্নোত্তর',
                'meta_title' => 'FAQ',
                'meta_title_bn' => 'প্রশ্নোত্তর',
                'meta_description' => 'Frequently asked questions about Latafa orders, stitching, and delivery.',
                'meta_description_bn' => 'লাতাফা অর্ডার, স্টিচিং ও ডেলিভারি নিয়ে প্রায় জিজ্ঞাসিত প্রশ্ন।',
                'sections' => [
                    'items' => [
                        'items' => [
                            [
                                'q' => 'Do you offer COD?',
                                'q_bn' => 'ক্যাশ অন ডেলিভারি আছে?',
                                'a' => 'Yes. Cash on Delivery is available across Bangladesh.',
                                'a_bn' => 'হ্যাঁ। সারা বাংলাদেশে ক্যাশ অন ডেলিভারি আছে।',
                            ],
                            [
                                'q' => 'Can I get custom stitching?',
                                'q_bn' => 'কাস্টম স্টিচিং করা যায়?',
                                'a' => 'Many pieces offer stitching with size selection at checkout.',
                                'a_bn' => 'অনেক পিসে চেকআউটে সাইজ বেছে স্টিচিং নেওয়া যায়।',
                            ],
                            [
                                'q' => 'How long does delivery take?',
                                'q_bn' => 'ডেলিভারিতে কতদিন লাগে?',
                                'a' => 'Typically 2–3 days inside Dhaka Metro and 3–5 days nationwide.',
                                'a_bn' => 'সাধারণত ঢাকা মেট্রোতে ২–৩ দিন এবং সারা দেশে ৩–৫ দিন।',
                            ],
                        ],
                    ],
                ],
            ],
            'wholesale' => [
                'title' => 'Wholesale',
                'title_bn' => 'হোলসেল',
                'meta_title' => 'Wholesale',
                'meta_title_bn' => 'হোলসেল',
                'meta_description' => 'Wholesale partnership with Latafa for boutiques and retailers in Bangladesh.',
                'meta_description_bn' => 'বাংলাদেশের বাটিক ও রিটেইলারদের জন্য লাতাফা হোলসেল পার্টনারশিপ।',
                'sections' => [
                    'intro' => [
                        'title' => 'Wholesale with Latafa',
                        'title_bn' => 'লাতাফার হোলসেল',
                        'body' => 'Bangladesh-designed ethnic and festive collections for boutiques and retailers. Email wholesale@latafa.com for pricing and MOQ.',
                        'body_bn' => 'বাটিক ও রিটেইলারদের জন্য বাংলাদেশে ডিজাইন করা এথনিক ও ফেস্টিভ কালেকশন। মূল্য ও মোকের জন্য wholesale@latafa.com এ লিখুন।',
                    ],
                ],
            ],
            'policy-delivery-returns' => [
                'title' => 'Delivery & Returns',
                'title_bn' => 'ডেলিভারি ও রিটার্ন',
                'meta_title' => 'Delivery & Returns',
                'meta_title_bn' => 'ডেলিভারি ও রিটার্ন',
                'meta_description' => 'Latafa shipping rates, COD, open-box inspection, exchanges, and returns for Bangladesh shoppers.',
                'meta_description_bn' => 'লাতাফার শিপিং রেট, সিওডি, ওপেন-বক্স ইন্সপেকশন, এক্সচেঞ্জ ও রিটার্ন নীতি।',
            ],
            'policy-privacy' => [
                'title' => 'Privacy Policy',
                'title_bn' => 'প্রাইভেসি পলিসি',
                'meta_title' => 'Privacy Policy',
                'meta_title_bn' => 'প্রাইভেসি পলিসি',
                'meta_description' => 'How Latafa collects, uses, and protects your personal data.',
                'meta_description_bn' => 'লাতাফা কীভাবে আপনার ব্যক্তিগত তথ্য সংগ্রহ, ব্যবহার ও সুরক্ষা করে।',
            ],
            'policy-terms' => [
                'title' => 'Terms & Conditions',
                'title_bn' => 'শর্তাবলি',
                'meta_title' => 'Terms & Conditions',
                'meta_title_bn' => 'শর্তাবলি',
                'meta_description' => 'Latafa terms for orders, custom stitching, pricing, and liability.',
                'meta_description_bn' => 'অর্ডার, কাস্টম স্টিচিং, মূল্য ও দায়বদ্ধতা সংক্রান্ত লাতাফার শর্তাবলি।',
            ],
        ];
    }
}
