<?php

namespace App\Services\Product;

use Illuminate\Http\Request;

/**
 * Singleton Service: Single Source of Truth for normalizing, sanitizing,
 * and unpacking per-product `section_settings` across Create, Update,
 * Auto-Save Step, and Storefront Render.
 */
class ProductSectionSettingsService
{
    private static ?self $instance = null;

    /**
     * Core accordion / dossier / commercial section keys (excludes `footer` which has its own schema).
     */
    public const CORE_SECTION_KEYS = [
        'dossier',
        'sec1',
        'sec2',
        'sec3',
        'sec4',
        'sec5',
        'sec6',
        'buy_box',
        'related',
    ];

    /**
     * Default display order for the 6 monograph accordion sections.
     */
    public const DEFAULT_DOSSIER_ORDER = [
        'sec1',
        'sec2',
        'sec3',
        'sec4',
        'sec5',
        'sec6',
    ];

    private function __construct()
    {
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Extract raw section_settings payload from either single JSON payload
     * (`section_settings_json` — immune to PHP max_input_vars truncation)
     * or legacy nested `section_settings[...]` form arrays.
     */
    public function extractRawPayload(Request $request, array $validated = []): ?array
    {
        if ($request->filled('section_settings_json')) {
            $decoded = json_decode((string) $request->input('section_settings_json'), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        if ($request->has('section_settings')) {
            $input = $request->input('section_settings');
            return is_array($input) ? $input : [];
        }

        if (array_key_exists('section_settings', $validated) && is_array($validated['section_settings'])) {
            return $validated['section_settings'];
        }

        return null;
    }

    /**
     * Normalize, validate, and XSS-sanitize all section settings while preserving
     * explicit empty-string clears (immune to ConvertEmptyStringsToNull) and
     * untouched sections in partial step updates.
     */
    public function normalize(array $raw, array $existing = []): array
    {
        $clean = is_array($existing) ? $existing : [];

        // 0. Hero Header & Top Navigation Labels
        if (isset($raw['hero_header']) && is_array($raw['hero_header'])) {
            $hhRaw = $raw['hero_header'];
            $hhExist = is_array($clean['hero_header'] ?? null) ? $clean['hero_header'] : [];
            $clean['hero_header'] = [
                'back_to_products_en' => $this->resolveText($hhRaw, $hhExist, 'back_to_products_en'),
                'back_to_products_ar' => $this->resolveText($hhRaw, $hhExist, 'back_to_products_ar'),
                'breadcrumb_home_en' => $this->resolveText($hhRaw, $hhExist, 'breadcrumb_home_en'),
                'breadcrumb_home_ar' => $this->resolveText($hhRaw, $hhExist, 'breadcrumb_home_ar'),
                'breadcrumb_products_en' => $this->resolveText($hhRaw, $hhExist, 'breadcrumb_products_en'),
                'breadcrumb_products_ar' => $this->resolveText($hhRaw, $hhExist, 'breadcrumb_products_ar'),
                'reviews_label_en' => $this->resolveText($hhRaw, $hhExist, 'reviews_label_en'),
                'reviews_label_ar' => $this->resolveText($hhRaw, $hhExist, 'reviews_label_ar'),
                'sku_label_en' => $this->resolveText($hhRaw, $hhExist, 'sku_label_en'),
                'sku_label_ar' => $this->resolveText($hhRaw, $hhExist, 'sku_label_ar'),
            ];
        }

        // 1. Core Dossier, Monograph (sec1-sec6), Buy Box & Related Sections
        foreach (self::CORE_SECTION_KEYS as $key) {
            if (!array_key_exists($key, $raw)) {
                // Partial submission did not touch this section — preserve existing
                continue;
            }

            $sec = is_array($raw[$key]) ? $raw[$key] : [];
            $existSec = is_array($clean[$key] ?? null) ? $clean[$key] : [];

            $contentScreenMode = $this->resolveText($sec, $existSec, 'content_screen_mode', 'unified');
            if (!in_array($contentScreenMode, ['unified', 'per_screen'], true)) {
                $contentScreenMode = 'unified';
            }

            $normalized = [
                'enabled_desktop' => $this->resolveBool($sec, $existSec, 'enabled_desktop', true),
                'enabled_mobile' => $this->resolveBool($sec, $existSec, 'enabled_mobile', true),
                'default_open' => $this->resolveBool($sec, $existSec, 'default_open', $key === 'sec1'),
                'custom_content_enabled' => $this->resolveBool($sec, $existSec, 'custom_content_enabled', false),
                'content_screen_mode' => $contentScreenMode,
                'title_en' => $this->resolveText($sec, $existSec, 'title_en'),
                'title_ar' => $this->resolveText($sec, $existSec, 'title_ar'),
                'subtitle_en' => $this->resolveText($sec, $existSec, 'subtitle_en'),
                'subtitle_ar' => $this->resolveText($sec, $existSec, 'subtitle_ar'),
                'badge_en' => $this->resolveText($sec, $existSec, 'badge_en'),
                'badge_ar' => $this->resolveText($sec, $existSec, 'badge_ar'),
                'section_tag_en' => $this->resolveText($sec, $existSec, 'section_tag_en'),
                'section_tag_ar' => $this->resolveText($sec, $existSec, 'section_tag_ar'),
                'pill_label_en' => $this->resolveText($sec, $existSec, 'pill_label_en'),
                'pill_label_ar' => $this->resolveText($sec, $existSec, 'pill_label_ar'),
                'custom_content_en' => $this->resolveRichHtml($sec, $existSec, 'custom_content_en'),
                'custom_content_ar' => $this->resolveRichHtml($sec, $existSec, 'custom_content_ar'),
                'custom_content_mobile_en' => $this->resolveRichHtml($sec, $existSec, 'custom_content_mobile_en'),
                'custom_content_mobile_ar' => $this->resolveRichHtml($sec, $existSec, 'custom_content_mobile_ar'),
            ];

            // Dossier-specific controls
            if ($key === 'dossier') {
                $normalized['expand_all_en'] = $this->resolveText($sec, $existSec, 'expand_all_en');
                $normalized['expand_all_ar'] = $this->resolveText($sec, $existSec, 'expand_all_ar');
                $normalized['collapse_all_en'] = $this->resolveText($sec, $existSec, 'collapse_all_en');
                $normalized['collapse_all_ar'] = $this->resolveText($sec, $existSec, 'collapse_all_ar');
            }

            // Generic structured items (sec1 ingredients, sec2 biomarkers, sec3 steps)
            if (array_key_exists('items', $sec) && is_array($sec['items'])) {
                $normalized['items'] = array_values(array_filter(array_map(function ($item) {
                    if (!is_array($item)) {
                        return null;
                    }
                    $cleaned = [];
                    foreach ($item as $ik => $iv) {
                        $cleaned[$ik] = is_string($iv) ? trim($iv) : $iv;
                    }
                    return !empty(array_filter($cleaned, fn ($v) => $v !== null && $v !== '')) ? $cleaned : null;
                }, $sec['items'])));
            } elseif (array_key_exists('items_present', $sec) || array_key_exists('present', $sec)) {
                $normalized['items'] = [];
            } elseif (isset($existSec['items'])) {
                $normalized['items'] = $existSec['items'];
            }

            // Section 1: Active Bio-Compounds & Quality Badges
            if ($key === 'sec1') {
                $normalized['intro_en'] = $this->resolveText($sec, $existSec, 'intro_en');
                $normalized['intro_ar'] = $this->resolveText($sec, $existSec, 'intro_ar');
                $normalized['pill_count_label_en'] = $this->resolveText($sec, $existSec, 'pill_count_label_en');
                $normalized['pill_count_label_ar'] = $this->resolveText($sec, $existSec, 'pill_count_label_ar');
                $normalized['purity_tag_en'] = $this->resolveText($sec, $existSec, 'purity_tag_en');
                $normalized['purity_tag_ar'] = $this->resolveText($sec, $existSec, 'purity_tag_ar');
                $normalized['use_custom_items'] = $this->resolveBool(
                    $sec,
                    $existSec,
                    'use_custom_items',
                    !empty($normalized['items'])
                );

                if (array_key_exists('quality_badges', $sec) && is_array($sec['quality_badges'])) {
                    $normalized['quality_badges'] = array_values(array_filter(array_map(function ($b) {
                        if (!is_array($b)) {
                            return null;
                        }
                        $textEn = trim((string) ($b['text_en'] ?? ''));
                        $textAr = trim((string) ($b['text_ar'] ?? ''));
                        if ($textEn === '' && $textAr === '') {
                            return null;
                        }
                        return [
                            'icon' => trim((string) ($b['icon'] ?? 'fa-check-double')) ?: 'fa-check-double',
                            'text_en' => $textEn,
                            'text_ar' => $textAr,
                        ];
                    }, $sec['quality_badges'])));
                    $normalized['quality_badges_customized'] = true;
                } elseif (array_key_exists('quality_badges_present', $sec)) {
                    $normalized['quality_badges'] = [];
                    $normalized['quality_badges_customized'] = true;
                } elseif (isset($existSec['quality_badges'])) {
                    $normalized['quality_badges'] = $existSec['quality_badges'];
                    $normalized['quality_badges_customized'] = (bool) ($existSec['quality_badges_customized'] ?? false);
                }
            }

            // Section 2: Clinical Benefits, Biomarkers & 3-Phase Timeline
            if ($key === 'sec2') {
                $normalized['intro_en'] = $this->resolveText($sec, $existSec, 'intro_en');
                $normalized['intro_ar'] = $this->resolveText($sec, $existSec, 'intro_ar');
                $normalized['pill_count_label_en'] = $this->resolveText($sec, $existSec, 'pill_count_label_en');
                $normalized['pill_count_label_ar'] = $this->resolveText($sec, $existSec, 'pill_count_label_ar');
                $normalized['timeline_heading_en'] = $this->resolveText($sec, $existSec, 'timeline_heading_en');
                $normalized['timeline_heading_ar'] = $this->resolveText($sec, $existSec, 'timeline_heading_ar');

                if (array_key_exists('benefits', $sec) && is_array($sec['benefits'])) {
                    $normalized['benefits'] = array_values(array_filter(array_map(function ($b) {
                        if (is_array($b)) {
                            $en = trim((string) ($b['text_en'] ?? ''));
                            $ar = trim((string) ($b['text_ar'] ?? ''));
                            return ($en !== '' || $ar !== '') ? ['text_en' => $en, 'text_ar' => $ar] : null;
                        }
                        $val = trim((string) $b);
                        return $val !== '' ? ['text_en' => $val, 'text_ar' => $val] : null;
                    }, $sec['benefits'])));
                } elseif (array_key_exists('benefits_present', $sec) || array_key_exists('present', $sec)) {
                    $normalized['benefits'] = [];
                } elseif (isset($existSec['benefits'])) {
                    $normalized['benefits'] = $existSec['benefits'];
                }

                $normalized['use_custom_benefits'] = $this->resolveBool(
                    $sec,
                    $existSec,
                    'use_custom_benefits',
                    !empty($normalized['benefits'])
                );

                if (array_key_exists('phases', $sec) && is_array($sec['phases'])) {
                    $normalized['phases'] = array_values(array_filter(array_map(function ($p) {
                        if (!is_array($p)) {
                            return null;
                        }
                        $labelEn = trim((string) ($p['phase_label_en'] ?? $p['phase_label'] ?? ''));
                        $labelAr = trim((string) ($p['phase_label_ar'] ?? $p['phase_label'] ?? ''));
                        $titleEn = trim((string) ($p['title_en'] ?? ''));
                        $titleAr = trim((string) ($p['title_ar'] ?? ''));
                        $descEn = trim((string) ($p['description_en'] ?? ''));
                        $descAr = trim((string) ($p['description_ar'] ?? ''));
                        if ($labelEn === '' && $labelAr === '' && $titleEn === '' && $titleAr === '') {
                            return null;
                        }
                        return [
                            'phase_label' => $labelEn ?: $labelAr,
                            'phase_label_en' => $labelEn,
                            'phase_label_ar' => $labelAr,
                            'title_en' => $titleEn,
                            'title_ar' => $titleAr,
                            'description_en' => $descEn,
                            'description_ar' => $descAr,
                        ];
                    }, $sec['phases'])));
                    $normalized['phases_customized'] = true;
                } elseif (array_key_exists('phases_present', $sec)) {
                    $normalized['phases'] = [];
                    $normalized['phases_customized'] = true;
                } elseif (isset($existSec['phases'])) {
                    $normalized['phases'] = $existSec['phases'];
                    $normalized['phases_customized'] = (bool) ($existSec['phases_customized'] ?? false);
                }
            }

            // Section 3: Protocol, Directives & Visual Protocol Cards
            if ($key === 'sec3') {
                $normalized['dose_badge_en'] = $this->resolveText($sec, $existSec, 'dose_badge_en');
                $normalized['dose_badge_ar'] = $this->resolveText($sec, $existSec, 'dose_badge_ar');
                $normalized['directive_label_en'] = $this->resolveText($sec, $existSec, 'directive_label_en');
                $normalized['directive_label_ar'] = $this->resolveText($sec, $existSec, 'directive_label_ar');
                $normalized['primary_directive_en'] = $this->resolveText($sec, $existSec, 'primary_directive_en');
                $normalized['primary_directive_ar'] = $this->resolveText($sec, $existSec, 'primary_directive_ar');
                $normalized['use_custom_directive'] = $this->resolveBool(
                    $sec,
                    $existSec,
                    'use_custom_directive',
                    $normalized['primary_directive_en'] !== '' || $normalized['primary_directive_ar'] !== ''
                );

                if (array_key_exists('cards', $sec) && is_array($sec['cards'])) {
                    $normalized['cards'] = array_values(array_filter(array_map(function ($c) {
                        if (!is_array($c)) {
                            return null;
                        }
                        $tEn = trim((string) ($c['title_en'] ?? ''));
                        $tAr = trim((string) ($c['title_ar'] ?? ''));
                        if ($tEn === '' && $tAr === '') {
                            return null;
                        }
                        return [
                            'icon' => trim((string) ($c['icon'] ?? 'fa-circle-check')) ?: 'fa-circle-check',
                            'title_en' => $tEn,
                            'title_ar' => $tAr,
                            'description_en' => trim((string) ($c['description_en'] ?? '')),
                            'description_ar' => trim((string) ($c['description_ar'] ?? '')),
                        ];
                    }, $sec['cards'])));
                    $normalized['cards_customized'] = true;
                } elseif (array_key_exists('cards_present', $sec)) {
                    $normalized['cards'] = [];
                    $normalized['cards_customized'] = true;
                } elseif (isset($existSec['cards'])) {
                    $normalized['cards'] = $existSec['cards'];
                    $normalized['cards_customized'] = (bool) ($existSec['cards_customized'] ?? false);
                }
            }

            // Section 4: Science Mechanism, Diagram, Pathways & Research Note
            if ($key === 'sec4') {
                $normalized['mechanism_en'] = $this->resolveText($sec, $existSec, 'mechanism_en');
                $normalized['mechanism_ar'] = $this->resolveText($sec, $existSec, 'mechanism_ar');
                $normalized['research_note_en'] = $this->resolveText($sec, $existSec, 'research_note_en');
                $normalized['research_note_ar'] = $this->resolveText($sec, $existSec, 'research_note_ar');
                $normalized['diagram_image'] = $this->sanitizeUrl($this->resolveText($sec, $existSec, 'diagram_image'));
                $normalized['use_custom_mechanism'] = $this->resolveBool(
                    $sec,
                    $existSec,
                    'use_custom_mechanism',
                    $normalized['mechanism_en'] !== '' || $normalized['mechanism_ar'] !== ''
                );

                if (array_key_exists('pathways', $sec) && is_array($sec['pathways'])) {
                    $normalized['pathways'] = array_values(array_filter(array_map(function ($p) {
                        if (!is_array($p)) {
                            return null;
                        }
                        $tEn = trim((string) ($p['title_en'] ?? ''));
                        $tAr = trim((string) ($p['title_ar'] ?? ''));
                        if ($tEn === '' && $tAr === '') {
                            return null;
                        }
                        return [
                            'icon' => trim((string) ($p['icon'] ?? 'fa-atom')) ?: 'fa-atom',
                            'title_en' => $tEn,
                            'title_ar' => $tAr,
                            'description_en' => trim((string) ($p['description_en'] ?? '')),
                            'description_ar' => trim((string) ($p['description_ar'] ?? '')),
                        ];
                    }, $sec['pathways'])));
                    $normalized['pathways_customized'] = true;
                } elseif (array_key_exists('pathways_present', $sec)) {
                    $normalized['pathways'] = [];
                    $normalized['pathways_customized'] = true;
                } elseif (isset($existSec['pathways'])) {
                    $normalized['pathways'] = $existSec['pathways'];
                    $normalized['pathways_customized'] = (bool) ($existSec['pathways_customized'] ?? false);
                }
            }

            // Section 5: Safety Directives, Warnings, Contraindications & Purity Badges
            if ($key === 'sec5') {
                $normalized['warning_box_title_en'] = $this->resolveText($sec, $existSec, 'warning_box_title_en');
                $normalized['warning_box_title_ar'] = $this->resolveText($sec, $existSec, 'warning_box_title_ar');
                $normalized['contraindications_title_en'] = $this->resolveText($sec, $existSec, 'contraindications_title_en');
                $normalized['contraindications_title_ar'] = $this->resolveText($sec, $existSec, 'contraindications_title_ar');
                $normalized['warnings_en'] = $this->resolveText($sec, $existSec, 'warnings_en');
                $normalized['warnings_ar'] = $this->resolveText($sec, $existSec, 'warnings_ar');
                $normalized['contraindications_en'] = $this->resolveText($sec, $existSec, 'contraindications_en');
                $normalized['contraindications_ar'] = $this->resolveText($sec, $existSec, 'contraindications_ar');
                $normalized['use_custom_safety'] = $this->resolveBool(
                    $sec,
                    $existSec,
                    'use_custom_safety',
                    $normalized['warnings_en'] !== '' || $normalized['warnings_ar'] !== '' || $normalized['contraindications_en'] !== '' || $normalized['contraindications_ar'] !== ''
                );

                if (array_key_exists('purity_badges', $sec) && is_array($sec['purity_badges'])) {
                    $normalized['purity_badges'] = array_values(array_filter(array_map(function ($pb) {
                        if (!is_array($pb)) {
                            return null;
                        }
                        $tEn = trim((string) ($pb['text_en'] ?? ''));
                        $tAr = trim((string) ($pb['text_ar'] ?? ''));
                        if ($tEn === '' && $tAr === '') {
                            return null;
                        }
                        return [
                            'icon' => trim((string) ($pb['icon'] ?? 'fa-circle-check')) ?: 'fa-circle-check',
                            'text_en' => $tEn,
                            'text_ar' => $tAr,
                        ];
                    }, $sec['purity_badges'])));
                    $normalized['purity_badges_customized'] = true;
                } elseif (array_key_exists('purity_badges_present', $sec)) {
                    $normalized['purity_badges'] = [];
                    $normalized['purity_badges_customized'] = true;
                } elseif (isset($existSec['purity_badges'])) {
                    $normalized['purity_badges'] = $existSec['purity_badges'];
                    $normalized['purity_badges_customized'] = (bool) ($existSec['purity_badges_customized'] ?? false);
                }
            }

            // Section 6: Certifications & Technical Specs (values + editable labels)
            if ($key === 'sec6') {
                if (array_key_exists('certificates', $sec) && is_array($sec['certificates'])) {
                    $normalized['certificates'] = array_values(array_filter(array_map(function ($cert) {
                        if (!is_array($cert)) {
                            return null;
                        }
                        $nEn = trim((string) ($cert['name_en'] ?? ''));
                        $nAr = trim((string) ($cert['name_ar'] ?? ''));
                        if ($nEn === '' && $nAr === '') {
                            return null;
                        }
                        return [
                            'icon' => trim((string) ($cert['icon'] ?? 'fa-award')) ?: 'fa-award',
                            'name_en' => $nEn,
                            'name_ar' => $nAr,
                            'standard' => trim((string) ($cert['standard'] ?? '')),
                        ];
                    }, $sec['certificates'])));
                    $normalized['certificates_customized'] = true;
                } elseif (array_key_exists('certificates_present', $sec)) {
                    $normalized['certificates'] = [];
                    $normalized['certificates_customized'] = true;
                } elseif (isset($existSec['certificates'])) {
                    $normalized['certificates'] = $existSec['certificates'];
                    $normalized['certificates_customized'] = (bool) ($existSec['certificates_customized'] ?? false);
                }

                $existSpecs = is_array($existSec['specs'] ?? null) ? $existSec['specs'] : [];
                if (array_key_exists('specs', $sec) && is_array($sec['specs'])) {
                    $spRaw = $sec['specs'];
                    $specKeys = [
                        'supply_volume_en', 'supply_volume_ar', 'supply_volume_label_en', 'supply_volume_label_ar',
                        'sku_label_en', 'sku_label_ar',
                        'facility_standards_en', 'facility_standards_ar', 'facility_standards_label_en', 'facility_standards_label_ar',
                        'delivery_matrix_en', 'delivery_matrix_ar', 'delivery_matrix_label_en', 'delivery_matrix_label_ar',
                        'shelf_life_en', 'shelf_life_ar', 'shelf_life_label_en', 'shelf_life_label_ar',
                    ];
                    $cleanSpecs = [];
                    foreach ($specKeys as $sk) {
                        $cleanSpecs[$sk] = $this->resolveText($spRaw, $existSpecs, $sk);
                    }
                    $normalized['specs'] = $cleanSpecs;
                } else {
                    $normalized['specs'] = $existSpecs;
                }
            }

            // Section 7: Buy Box & Commercial Hub
            if ($key === 'buy_box') {
                $normalized['stock_status_en'] = $this->resolveText($sec, $existSec, 'stock_status_en');
                $normalized['stock_status_ar'] = $this->resolveText($sec, $existSec, 'stock_status_ar');
                $normalized['save_badge_en'] = $this->resolveText($sec, $existSec, 'save_badge_en');
                $normalized['save_badge_ar'] = $this->resolveText($sec, $existSec, 'save_badge_ar');
                $normalized['qty_label_en'] = $this->resolveText($sec, $existSec, 'qty_label_en');
                $normalized['qty_label_ar'] = $this->resolveText($sec, $existSec, 'qty_label_ar');
                $normalized['btn_add_cart_en'] = $this->resolveText($sec, $existSec, 'btn_add_cart_en');
                $normalized['btn_add_cart_ar'] = $this->resolveText($sec, $existSec, 'btn_add_cart_ar');
                $normalized['show_buy_now'] = $this->resolveBool($sec, $existSec, 'show_buy_now', false);
                $normalized['btn_buy_now_en'] = $this->resolveText($sec, $existSec, 'btn_buy_now_en');
                $normalized['btn_buy_now_ar'] = $this->resolveText($sec, $existSec, 'btn_buy_now_ar');
                $normalized['cta_subtext_en'] = $this->resolveText($sec, $existSec, 'cta_subtext_en');
                $normalized['cta_subtext_ar'] = $this->resolveText($sec, $existSec, 'cta_subtext_ar');
                $normalized['guarantee_days'] = array_key_exists('guarantee_days', $sec)
                    ? max(0, (int) ($sec['guarantee_days'] ?? 0))
                    : (int) ($existSec['guarantee_days'] ?? 30);
                $normalized['guarantee_text_en'] = $this->resolveText($sec, $existSec, 'guarantee_text_en');
                $normalized['guarantee_text_ar'] = $this->resolveText($sec, $existSec, 'guarantee_text_ar');
                $normalized['guarantee_title_en'] = $this->resolveText($sec, $existSec, 'guarantee_title_en');
                $normalized['guarantee_title_ar'] = $this->resolveText($sec, $existSec, 'guarantee_title_ar');

                if (array_key_exists('trust_badges', $sec) && is_array($sec['trust_badges'])) {
                    $normalized['trust_badges'] = array_values(array_filter(array_map(function ($tb) {
                        if (!is_array($tb)) {
                            return null;
                        }
                        $tEn = trim((string) ($tb['text_en'] ?? ''));
                        $tAr = trim((string) ($tb['text_ar'] ?? ''));
                        if ($tEn === '' && $tAr === '') {
                            return null;
                        }
                        return [
                            'icon' => trim((string) ($tb['icon'] ?? 'fa-circle-check')) ?: 'fa-circle-check',
                            'text_en' => $tEn,
                            'text_ar' => $tAr,
                        ];
                    }, $sec['trust_badges'])));
                    $normalized['trust_badges_customized'] = true;
                } elseif (array_key_exists('trust_badges_present', $sec)) {
                    $normalized['trust_badges'] = [];
                    $normalized['trust_badges_customized'] = true;
                } elseif (isset($existSec['trust_badges'])) {
                    $normalized['trust_badges'] = $existSec['trust_badges'];
                    $normalized['trust_badges_customized'] = (bool) ($existSec['trust_badges_customized'] ?? false);
                }
            }

            // Section 8: Related Formulations & Synergistic Protocol Bundle
            if ($key === 'related') {
                $normalized['explore_all_en'] = $this->resolveText($sec, $existSec, 'explore_all_en');
                $normalized['explore_all_ar'] = $this->resolveText($sec, $existSec, 'explore_all_ar');
                $normalized['card_grade_label_en'] = $this->resolveText($sec, $existSec, 'card_grade_label_en');
                $normalized['card_grade_label_ar'] = $this->resolveText($sec, $existSec, 'card_grade_label_ar');
                $normalized['card_cta_en'] = $this->resolveText($sec, $existSec, 'card_cta_en');
                $normalized['card_cta_ar'] = $this->resolveText($sec, $existSec, 'card_cta_ar');

                if (isset($sec['bundle']) && is_array($sec['bundle'])) {
                    $bRaw = $sec['bundle'];
                    $bExist = is_array($existSec['bundle'] ?? null) ? $existSec['bundle'] : [];
                    $bDiscType = in_array($bRaw['discount_type'] ?? '', ['percentage', 'fixed'], true)
                        ? $bRaw['discount_type']
                        : ($bExist['discount_type'] ?? 'percentage');
                    $bDiscVal = array_key_exists('discount_value', $bRaw)
                        ? (float) ($bRaw['discount_value'] ?? 0)
                        : (float) ($bExist['discount_value'] ?? 15.0);
                    $bDiscVal = $bDiscType === 'percentage'
                        ? max(0.0, min(100.0, $bDiscVal))
                        : max(0.0, $bDiscVal);

                    $normalized['bundle'] = [
                        'enabled' => $this->resolveBool($bRaw, $bExist, 'enabled', false),
                        'discount_type' => $bDiscType,
                        'discount_value' => $bDiscVal,
                        'badge_en' => $this->resolveText($bRaw, $bExist, 'badge_en'),
                        'badge_ar' => $this->resolveText($bRaw, $bExist, 'badge_ar'),
                        'synergy_pill_en' => $this->resolveText($bRaw, $bExist, 'synergy_pill_en'),
                        'synergy_pill_ar' => $this->resolveText($bRaw, $bExist, 'synergy_pill_ar'),
                        'title_en' => $this->resolveText($bRaw, $bExist, 'title_en'),
                        'title_ar' => $this->resolveText($bRaw, $bExist, 'title_ar'),
                        'subtitle_en' => $this->resolveText($bRaw, $bExist, 'subtitle_en'),
                        'subtitle_ar' => $this->resolveText($bRaw, $bExist, 'subtitle_ar'),
                        'primary_tag_en' => $this->resolveText($bRaw, $bExist, 'primary_tag_en'),
                        'primary_tag_ar' => $this->resolveText($bRaw, $bExist, 'primary_tag_ar'),
                        'original_total_label_en' => $this->resolveText($bRaw, $bExist, 'original_total_label_en'),
                        'original_total_label_ar' => $this->resolveText($bRaw, $bExist, 'original_total_label_ar'),
                        'discount_label_en' => $this->resolveText($bRaw, $bExist, 'discount_label_en'),
                        'discount_label_ar' => $this->resolveText($bRaw, $bExist, 'discount_label_ar'),
                        'final_price_label_en' => $this->resolveText($bRaw, $bExist, 'final_price_label_en'),
                        'final_price_label_ar' => $this->resolveText($bRaw, $bExist, 'final_price_label_ar'),
                        'cta_text_en' => $this->resolveText($bRaw, $bExist, 'cta_text_en'),
                        'cta_text_ar' => $this->resolveText($bRaw, $bExist, 'cta_text_ar'),
                        'cta_subtext_en' => $this->resolveText($bRaw, $bExist, 'cta_subtext_en'),
                        'cta_subtext_ar' => $this->resolveText($bRaw, $bExist, 'cta_subtext_ar'),
                        'product_ids' => array_values(array_unique(array_filter(array_map('intval', (array) ($bRaw['product_ids'] ?? []))))),
                    ];
                } elseif (isset($existSec['bundle'])) {
                    $normalized['bundle'] = $existSec['bundle'];
                }
            }

            $clean[$key] = $normalized;
        }

        // 2. Hero Media Overlays & Watermark
        if (isset($raw['hero_overlays']) && is_array($raw['hero_overlays'])) {
            $hoRaw = $raw['hero_overlays'];
            $hoExist = is_array($clean['hero_overlays'] ?? null) ? $clean['hero_overlays'] : [];

            $badges = [];
            if (array_key_exists('badges', $hoRaw) && is_array($hoRaw['badges'])) {
                foreach ($hoRaw['badges'] as $b) {
                    if (!is_array($b)) {
                        continue;
                    }
                    $tEn = trim((string) ($b['text_en'] ?? ''));
                    $tAr = trim((string) ($b['text_ar'] ?? ''));
                    if ($tEn === '' && $tAr === '') {
                        continue;
                    }
                    $pos = $b['position'] ?? 'top_right';
                    $style = $b['style'] ?? 'pill';
                    $badges[] = [
                        'id' => trim((string) ($b['id'] ?? '')) ?: ('b_' . uniqid()),
                        'position' => in_array($pos, ['top_right', 'top_left', 'bottom_left', 'bottom_right', 'highlights_rail'], true) ? $pos : 'top_right',
                        'icon' => trim((string) ($b['icon'] ?? 'fa-circle-check')) ?: 'fa-circle-check',
                        'text_en' => $tEn,
                        'text_ar' => $tAr,
                        'style' => in_array($style, ['pill', 'pulse_dot', 'solid', 'glass'], true) ? $style : 'pill',
                    ];
                }
            } elseif (!array_key_exists('badges_present', $hoRaw) && !array_key_exists('present', $hoRaw) && isset($hoExist['badges'])) {
                $badges = $hoExist['badges'];
            }

            $clean['hero_overlays'] = [
                'enabled_desktop' => $this->resolveBool($hoRaw, $hoExist, 'enabled_desktop', true),
                'enabled_mobile' => $this->resolveBool($hoRaw, $hoExist, 'enabled_mobile', true),
                'title_en' => $this->resolveText($hoRaw, $hoExist, 'title_en'),
                'title_ar' => $this->resolveText($hoRaw, $hoExist, 'title_ar'),
                'subtitle_en' => $this->resolveText($hoRaw, $hoExist, 'subtitle_en'),
                'subtitle_ar' => $this->resolveText($hoRaw, $hoExist, 'subtitle_ar'),
                'watermark_enabled' => $this->resolveBool($hoRaw, $hoExist, 'watermark_enabled', true),
                'watermark_en' => $this->resolveText($hoRaw, $hoExist, 'watermark_en'),
                'watermark_ar' => $this->resolveText($hoRaw, $hoExist, 'watermark_ar'),
                'badges' => $badges,
                'badges_customized' => true,
            ];
        }

        // 3. Protocol Duration Tiers (with accounting discount clamping)
        if (isset($raw['protocol_durations']) && is_array($raw['protocol_durations'])) {
            $pdRaw = $raw['protocol_durations'];
            $pdExist = is_array($clean['protocol_durations'] ?? null) ? $clean['protocol_durations'] : [];

            $tiers = [];
            if (array_key_exists('tiers', $pdRaw) && is_array($pdRaw['tiers'])) {
                foreach ($pdRaw['tiers'] as $t) {
                    if (!is_array($t)) {
                        continue;
                    }
                    $tEn = trim((string) ($t['title_en'] ?? ''));
                    $tAr = trim((string) ($t['title_ar'] ?? ''));
                    if ($tEn === '' && $tAr === '') {
                        continue;
                    }
                    $discType = in_array($t['discount_type'] ?? '', ['percentage', 'fixed'], true) ? $t['discount_type'] : 'percentage';
                    $discVal = (float) ($t['discount_value'] ?? 0);
                    $discVal = $discType === 'percentage'
                        ? max(0.0, min(100.0, $discVal))
                        : max(0.0, $discVal);

                    $tiers[] = [
                        'id' => trim((string) ($t['id'] ?? '')) ?: ('tier_' . uniqid()),
                        'title_en' => $tEn,
                        'title_ar' => $tAr,
                        'multiplier' => max(1, (int) ($t['multiplier'] ?? 1)),
                        'discount_type' => $discType,
                        'discount_value' => $discVal,
                        'badge_en' => trim((string) ($t['badge_en'] ?? '')),
                        'badge_ar' => trim((string) ($t['badge_ar'] ?? '')),
                        'serving_en' => trim((string) ($t['serving_en'] ?? '')),
                        'serving_ar' => trim((string) ($t['serving_ar'] ?? '')),
                        'is_recommended' => in_array($t['is_recommended'] ?? false, [true, 1, '1', 'true', 'on'], true),
                    ];
                }
            } elseif (!array_key_exists('tiers_present', $pdRaw) && !array_key_exists('present', $pdRaw) && isset($pdExist['tiers'])) {
                $tiers = $pdExist['tiers'];
            }

            $headingEn = array_key_exists('heading_en', $pdRaw)
                ? trim((string) ($pdRaw['heading_en'] ?? ''))
                : (array_key_exists('title_en', $pdRaw) ? trim((string) ($pdRaw['title_en'] ?? '')) : (string) ($pdExist['heading_en'] ?? ($pdExist['title_en'] ?? '')));
            $headingAr = array_key_exists('heading_ar', $pdRaw)
                ? trim((string) ($pdRaw['heading_ar'] ?? ''))
                : (array_key_exists('title_ar', $pdRaw) ? trim((string) ($pdRaw['title_ar'] ?? '')) : (string) ($pdExist['heading_ar'] ?? ($pdExist['title_ar'] ?? '')));
            $subheadingEn = array_key_exists('subheading_en', $pdRaw)
                ? trim((string) ($pdRaw['subheading_en'] ?? ''))
                : (array_key_exists('subtitle_en', $pdRaw) ? trim((string) ($pdRaw['subtitle_en'] ?? '')) : (string) ($pdExist['subheading_en'] ?? ($pdExist['subtitle_en'] ?? '')));
            $subheadingAr = array_key_exists('subheading_ar', $pdRaw)
                ? trim((string) ($pdRaw['subheading_ar'] ?? ''))
                : (array_key_exists('subtitle_ar', $pdRaw) ? trim((string) ($pdRaw['subtitle_ar'] ?? '')) : (string) ($pdExist['subheading_ar'] ?? ($pdExist['subtitle_ar'] ?? '')));

            $clean['protocol_durations'] = [
                'enabled_desktop' => $this->resolveBool($pdRaw, $pdExist, 'enabled_desktop', true),
                'enabled_mobile' => $this->resolveBool($pdRaw, $pdExist, 'enabled_mobile', true),
                'title_en' => $headingEn,
                'title_ar' => $headingAr,
                'subtitle_en' => $subheadingEn,
                'subtitle_ar' => $subheadingAr,
                'heading_en' => $headingEn,
                'heading_ar' => $headingAr,
                'subheading_en' => $subheadingEn,
                'subheading_ar' => $subheadingAr,
                'tiers' => $tiers,
                'tiers_customized' => true,
            ];
        }

        // 4. Custom Modular Blocks (FAQs, Rich Content, Features Grid)
        if (array_key_exists('custom_blocks', $raw) && is_array($raw['custom_blocks'])) {
            $clean['custom_blocks'] = [];
            foreach ($raw['custom_blocks'] as $cb) {
                if (!is_array($cb)) {
                    continue;
                }
                $titleEn = trim((string) ($cb['title_en'] ?? ''));
                $titleAr = trim((string) ($cb['title_ar'] ?? ''));
                if ($titleEn === '' && $titleAr === '') {
                    continue;
                }
                $cbType = in_array($cb['type'] ?? '', ['faq', 'rich_text', 'features_grid'], true)
                    ? $cb['type']
                    : 'faq';

                $items = [];
                if (is_array($cb['items'] ?? null)) {
                    foreach ($cb['items'] as $it) {
                        if (!is_array($it)) {
                            continue;
                        }
                        if ($cbType === 'faq') {
                            // Normalize BOTH canonical question_en/answer_en AND legacy q_en/a_en
                            $qEn = trim((string) ($it['question_en'] ?? $it['q_en'] ?? ''));
                            $qAr = trim((string) ($it['question_ar'] ?? $it['q_ar'] ?? ''));
                            $aEn = trim((string) ($it['answer_en'] ?? $it['a_en'] ?? ''));
                            $aAr = trim((string) ($it['answer_ar'] ?? $it['a_ar'] ?? ''));
                            if ($qEn !== '' || $qAr !== '') {
                                $items[] = [
                                    'question_en' => $qEn,
                                    'question_ar' => $qAr,
                                    'answer_en' => $aEn,
                                    'answer_ar' => $aAr,
                                ];
                            }
                        } elseif ($cbType === 'features_grid') {
                            $fTitleEn = trim((string) ($it['title_en'] ?? ''));
                            $fTitleAr = trim((string) ($it['title_ar'] ?? ''));
                            $fDescEn = trim((string) ($it['description_en'] ?? ''));
                            $fDescAr = trim((string) ($it['description_ar'] ?? ''));
                            if ($fTitleEn !== '' || $fTitleAr !== '') {
                                $items[] = [
                                    'icon' => trim((string) ($it['icon'] ?? 'fa-circle-check')) ?: 'fa-circle-check',
                                    'title_en' => $fTitleEn,
                                    'title_ar' => $fTitleAr,
                                    'description_en' => $fDescEn,
                                    'description_ar' => $fDescAr,
                                ];
                            }
                        }
                    }
                }

                $clean['custom_blocks'][] = [
                    'id' => trim((string) ($cb['id'] ?? '')) ?: ('cb_' . uniqid()),
                    'type' => $cbType,
                    'title_en' => $titleEn,
                    'title_ar' => $titleAr,
                    'subtitle_en' => trim((string) ($cb['subtitle_en'] ?? '')),
                    'subtitle_ar' => trim((string) ($cb['subtitle_ar'] ?? '')),
                    'enabled_desktop' => array_key_exists('enabled_desktop', $cb)
                        ? in_array($cb['enabled_desktop'], [true, 1, '1', 'true', 'on'], true)
                        : true,
                    'enabled_mobile' => array_key_exists('enabled_mobile', $cb)
                        ? in_array($cb['enabled_mobile'], [true, 1, '1', 'true', 'on'], true)
                        : true,
                    'content_en' => $this->sanitizeRichHtml((string) ($cb['content_en'] ?? '')),
                    'content_ar' => $this->sanitizeRichHtml((string) ($cb['content_ar'] ?? '')),
                    'items' => $items,
                ];
            }
        } elseif (array_key_exists('custom_blocks_present', $raw)) {
            $clean['custom_blocks'] = [];
        }

        // 5. Storefront Footer & Regulatory Trust Studio (dedicated block — never clobbered by core loop)
        if (isset($raw['footer']) && is_array($raw['footer'])) {
            $fRaw = $raw['footer'];
            $fExist = is_array($clean['footer'] ?? null) ? $clean['footer'] : [];
            $theme = $this->resolveText($fRaw, $fExist, 'theme', 'default');
            if (!in_array($theme, ['default', 'dark', 'light'], true)) {
                $theme = 'default';
            }

            $clean['footer'] = [
                'enabled_desktop' => $this->resolveBool($fRaw, $fExist, 'enabled_desktop', true),
                'enabled_mobile' => $this->resolveBool($fRaw, $fExist, 'enabled_mobile', true),
                'title_en' => $this->resolveText($fRaw, $fExist, 'title_en'),
                'title_ar' => $this->resolveText($fRaw, $fExist, 'title_ar'),
                'subtitle_en' => $this->resolveText($fRaw, $fExist, 'subtitle_en'),
                'subtitle_ar' => $this->resolveText($fRaw, $fExist, 'subtitle_ar'),
                'tagline_en' => $this->resolveText($fRaw, $fExist, 'tagline_en'),
                'tagline_ar' => $this->resolveText($fRaw, $fExist, 'tagline_ar'),
                'disclaimer_en' => $this->resolveText($fRaw, $fExist, 'disclaimer_en'),
                'disclaimer_ar' => $this->resolveText($fRaw, $fExist, 'disclaimer_ar'),
                'cta_enabled' => $this->resolveBool($fRaw, $fExist, 'cta_enabled', false),
                'cta_badge_en' => $this->resolveText($fRaw, $fExist, 'cta_badge_en'),
                'cta_badge_ar' => $this->resolveText($fRaw, $fExist, 'cta_badge_ar'),
                'cta_title_en' => $this->resolveText($fRaw, $fExist, 'cta_title_en'),
                'cta_title_ar' => $this->resolveText($fRaw, $fExist, 'cta_title_ar'),
                'cta_desc_en' => $this->resolveText($fRaw, $fExist, 'cta_desc_en'),
                'cta_desc_ar' => $this->resolveText($fRaw, $fExist, 'cta_desc_ar'),
                'cta_btn_text_en' => $this->resolveText($fRaw, $fExist, 'cta_btn_text_en'),
                'cta_btn_text_ar' => $this->resolveText($fRaw, $fExist, 'cta_btn_text_ar'),
                'cta_btn_url' => $this->sanitizeUrl($this->resolveText($fRaw, $fExist, 'cta_btn_url')),
                'show_social_links' => $this->resolveBool($fRaw, $fExist, 'show_social_links', true),
                'show_explore_links' => $this->resolveBool($fRaw, $fExist, 'show_explore_links', true),
                'show_support_links' => $this->resolveBool($fRaw, $fExist, 'show_support_links', true),
                'show_map_replay' => $this->resolveBool($fRaw, $fExist, 'show_map_replay', true),
                'show_disclaimer' => $this->resolveBool($fRaw, $fExist, 'show_disclaimer', true),
                'theme' => $theme,
            ];
        }

        // 6. Dossier Accordion Section Order
        if (isset($raw['section_order']) && is_array($raw['section_order'])) {
            $allowed = self::DEFAULT_DOSSIER_ORDER;
            $ordered = array_values(array_unique(array_intersect($raw['section_order'], $allowed)));
            foreach ($allowed as $fallbackKey) {
                if (!in_array($fallbackKey, $ordered, true)) {
                    $ordered[] = $fallbackKey;
                }
            }
            $clean['section_order'] = $ordered;
        }

        return $clean;
    }

    /**
     * Sanitize rich HTML content using DOMDocument allow-list.
     * Preserves safe formatting tags and safe class/id/href attributes while
     * stripping <script>, <iframe>, <style>, <svg>, event handlers (on*), and javascript:/data: URLs.
     */
    public function sanitizeRichHtml(?string $html): string
    {
        $html = trim((string) ($html ?? ''));
        if ($html === '') {
            return '';
        }

        $allowedTags = [
            'p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li',
            'h3', 'h4', 'h5', 'span', 'div', 'a', 'blockquote', 'hr',
        ];
        $forbiddenSubtrees = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'input', 'textarea', 'button', 'meta', 'link'];

        $prev = libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $wrapped = '<?xml encoding="utf-8" ?><div id="__bz_root__">' . $html . '</div>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $dom->getElementById('__bz_root__');
        if (!$root) {
            return e($html);
        }

        $this->cleanDomNode($root, $allowedTags, $forbiddenSubtrees);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    /**
     * Recursively sanitize DOM nodes in-place.
     */
    private function cleanDomNode(\DOMNode $node, array $allowedTags, array $forbiddenSubtrees): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->nodeType === XML_COMMENT_NODE) {
                $node->removeChild($child);
                continue;
            }

            if ($child->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }

            /** @var \DOMElement $child */
            $tag = strtolower($child->tagName);

            // Completely drop dangerous elements AND their contents
            if (in_array($tag, $forbiddenSubtrees, true)) {
                $node->removeChild($child);
                continue;
            }

            // Recursively clean children first
            $this->cleanDomNode($child, $allowedTags, $forbiddenSubtrees);

            // Unwrap disallowed non-dangerous tags (keep text content)
            if (!in_array($tag, $allowedTags, true)) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            // Filter attributes strictly
            $attrsToRemove = [];
            foreach ($child->attributes as $attr) {
                $attrName = strtolower($attr->nodeName);
                $attrVal = trim($attr->nodeValue);

                // Block all inline event handlers and style attributes
                if (str_starts_with($attrName, 'on') || $attrName === 'style') {
                    $attrsToRemove[] = $attr->nodeName;
                    continue;
                }

                if ($tag === 'a' && $attrName === 'href') {
                    $safeHref = $this->sanitizeUrl($attrVal);
                    if ($safeHref === '') {
                        $attrsToRemove[] = $attr->nodeName;
                    } else {
                        $child->setAttribute('href', $safeHref);
                    }
                    continue;
                }

                if ($tag === 'a' && $attrName === 'target') {
                    if ($attrVal === '_blank') {
                        $child->setAttribute('rel', 'noopener noreferrer');
                    } else {
                        $attrsToRemove[] = $attr->nodeName;
                    }
                    continue;
                }

                if (in_array($attrName, ['id', 'class', 'dir', 'rel'], true)) {
                    continue;
                }

                $attrsToRemove[] = $attr->nodeName;
            }

            foreach ($attrsToRemove as $rm) {
                $child->removeAttribute($rm);
            }
        }
    }

    /**
     * Validate URLs to prevent javascript: / data: / vbscript: XSS injections.
     */
    public function sanitizeUrl(?string $url): string
    {
        $url = trim((string) ($url ?? ''));
        if ($url === '') {
            return '';
        }

        // Allow safe relative paths and hash anchors
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return $url;
        }
        if (str_starts_with($url, '#')) {
            return $url;
        }

        $lower = strtolower(preg_replace('/[\x00-\x20\x7f]+/', '', $url));
        if (
            str_starts_with($lower, 'https://')
            || str_starts_with($lower, 'http://')
            || str_starts_with($lower, 'mailto:')
            || str_starts_with($lower, 'tel:')
        ) {
            return $url;
        }

        return '';
    }

    /**
     * Resolve text value distinguishing explicit empty/null submission from omitted key.
     */
    private function resolveText(array $src, array $exist, string $key, string $default = ''): string
    {
        if (array_key_exists($key, $src)) {
            return trim((string) ($src[$key] ?? ''));
        }

        return (string) ($exist[$key] ?? $default);
    }

    /**
     * Resolve rich HTML value distinguishing explicit empty/null submission from omitted key.
     */
    private function resolveRichHtml(array $src, array $exist, string $key): string
    {
        if (array_key_exists($key, $src)) {
            return $this->sanitizeRichHtml((string) ($src[$key] ?? ''));
        }

        return (string) ($exist[$key] ?? '');
    }

    /**
     * Resolve boolean toggle distinguishing explicit '0'/false from omitted key.
     */
    private function resolveBool(array $src, array $exist, string $key, bool $default = false): bool
    {
        if (array_key_exists($key, $src)) {
            return in_array($src[$key], [true, 1, '1', 'true', 'on'], true);
        }

        return array_key_exists($key, $exist) ? (bool) $exist[$key] : $default;
    }
}
