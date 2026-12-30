<x-layouts.customer :title="'SHOP CATALOG — ' . __('app.brand_name')" :description="'Explore clinical dietary formulations by category, rating, and price. Science-backed nutrition for cognitive health, energy, immunity, and joint mobility.'">
    @php
        $isRtl = app()->getLocale() === 'ar';
        $shopCartBtnText = \App\Models\Setting::get('btn_quick_add_text_' . ($isRtl ? 'ar' : 'en'), ($isRtl ? 'أضف للسلة' : 'ADD TO CART'));
    @endphp
    <div class="py-12 bg-[#F6F5EF] dark:bg-[#031827] min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">

            <!-- Title & Filters Bar -->
            <div class="space-y-6">
                <div class="space-y-2 text-center sm:text-start">
                    <span
                        class="text-xs font-extrabold uppercase tracking-[0.3em] text-[#0A4F78] dark:text-[#2A8FC2]">FORMULATION
                        CATALOG</span>
                    <h1 class="text-3xl sm:text-5xl font-black text-[#031827] dark:text-[#F6F5EF]">EXPLORE ALL PRODUCTS
                    </h1>
                </div>

                <div
                    class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white dark:bg-[#062B49] p-4 rounded-2xl border border-[#0A4F78]/15 shadow-sm">

                    <!-- Category Tabs -->
                    <div class="flex flex-wrap gap-2" id="shop-category-tabs">
                        <button onclick="filterShopCategory('ALL')"
                            class="shop-cat-btn px-4 py-2 rounded-xl text-xs uppercase font-extrabold tracking-wider bg-[#0A4F78] text-white cursor-pointer transition-colors duration-150">ALL</button>
                        <button onclick="filterShopCategory('COGNITIVE')"
                            class="shop-cat-btn px-4 py-2 rounded-xl text-xs uppercase font-extrabold tracking-wider bg-transparent text-[#031827] dark:text-white border border-[#0A4F78]/20 hover:border-[#0A4F78] cursor-pointer transition-colors duration-150">COGNITIVE</button>
                        <button onclick="filterShopCategory('ENERGY')"
                            class="shop-cat-btn px-4 py-2 rounded-xl text-xs uppercase font-extrabold tracking-wider bg-transparent text-[#031827] dark:text-white border border-[#0A4F78]/20 hover:border-[#0A4F78] cursor-pointer transition-colors duration-150">ENERGY</button>
                        <button onclick="filterShopCategory('IMMUNITY')"
                            class="shop-cat-btn px-4 py-2 rounded-xl text-xs uppercase font-extrabold tracking-wider bg-transparent text-[#031827] dark:text-white border border-[#0A4F78]/20 hover:border-[#0A4F78] cursor-pointer transition-colors duration-150">IMMUNITY</button>
                        <button onclick="filterShopCategory('WELLNESS')"
                            class="shop-cat-btn px-4 py-2 rounded-xl text-xs uppercase font-extrabold tracking-wider bg-transparent text-[#031827] dark:text-white border border-[#0A4F78]/20 hover:border-[#0A4F78] cursor-pointer transition-colors duration-150">WELLNESS</button>
                    </div>

                    <!-- Sort Selector -->
                    <div class="flex items-center gap-2 w-full sm:w-auto justify-between sm:justify-end">
                        <span class="text-xs font-bold uppercase text-[#031827]/60 dark:text-[#F6F5EF]/60">SORT
                            BY:</span>
                        <select id="shop-sort-select" onchange="sortShopProducts(this.value)"
                            class="bg-[#F6F5EF] dark:bg-[#031827] border border-[#0A4F78]/30 rounded-xl p-2.5 text-xs font-extrabold text-[#031827] dark:text-white focus:outline-none focus:border-[#2A8FC2] cursor-pointer">
                            <option value="FEATURED">FEATURED</option>
                            <option value="PRICE_LOW">PRICE: LOW &rarr; HIGH</option>
                            <option value="PRICE_HIGH">PRICE: HIGH &rarr; LOW</option>
                            <option value="RATING">HIGHEST RATING</option>
                        </select>
                    </div>

                </div>
            </div>

            <!-- Product Grid (2 columns on mobile, 3 on desktop) -->
            <div id="shop-products-grid"
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8 transition-opacity duration-300">
                <!-- Fallback Server-Rendered Cards while JS initializes -->
                @foreach ($products ?? [] as $product)
                    @php
                        $pSlug = is_array($product) ? $product['slug'] ?? '' : $product->slug ?? '';
                        $pName = is_array($product)
                            ? (app()->getLocale() === 'ar' && !empty($product['name_ar'])
                                ? $product['name_ar']
                                : $product['name_en'] ?? ($product['name'] ?? ''))
                            : $product->name ?? ($product->name_en ?? '');
                        $pCategory = is_array($product)
                            ? (app()->getLocale() === 'ar' && !empty($product['category_ar'])
                                ? $product['category_ar']
                                : $product['category_en'] ?? ($product['category']['name'] ?? 'SUPPLEMENT'))
                            : $product->category?->name ?? ($product->category?->name_en ?? 'SUPPLEMENT');
                        $pImage = is_array($product)
                            ? asset($product['image'] ?? 'assets/products/blue-mind.webp')
                            : $product->primary_image_url ?? asset('assets/products/blue-mind.webp');
                        $pShortDesc = is_array($product)
                            ? (app()->getLocale() === 'ar' && !empty($product['short_description_ar'])
                                ? $product['short_description_ar']
                                : $product['short_description_en'] ?? ($product['short_description'] ?? ''))
                            : $product->short_description ?? ($product->description ?? '');
                            $pPrice = is_array($product) ? ($product['price'] ?? 79) : ($product->price ?? 79);
                            $pSalePrice = is_array($product) ? ($product['sale_price'] ?? null) : ($product->sale_price ?? null);
                            $hasSale = $pSalePrice !== null && $pPrice !== null && (float) $pSalePrice < (float) $pPrice;
                            $displayPrice = $hasSale ? $pSalePrice : $pPrice;
                    @endphp
                    <div
                        class="bg-white dark:bg-[#062B49] rounded-3xl p-6 border border-[#0A4F78]/15 shadow-xl flex flex-col justify-between card-hover-lift">
                        <div class="space-y-4">
                            <div
                                class="aspect-square rounded-2xl overflow-hidden bg-[#031827] relative shadow-md">
                                <a href="{{ route('customer.product.show', $pSlug) }}"
                                    class="block w-full h-full overflow-hidden">
                                    <img src="{{ $pImage }}" alt="{{ $pName }}"
                                        width="400"
                                        height="400"
                                        loading="lazy"
                                        decoding="async"
                                        onerror="this.onerror=null; this.src='{{ asset('assets/products/blue-mind.webp') }}';"
                                        class="w-full h-full object-cover object-center hover:scale-108 transition-transform duration-700 ease-out" />
                                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#031827]/50 via-transparent to-transparent"></div>
                                    <div class="pointer-events-none absolute inset-0 ring-1 ring-inset ring-white/10 rounded-2xl"></div>
                                </a>
                                <span
                                    class="absolute top-3 left-3 z-10 text-[10px] font-black uppercase tracking-wider px-2.5 py-1 rounded-full bg-white/90 dark:bg-[#031827]/90 text-[#0A4F78] dark:text-[#2A8FC2] shadow-sm border border-white/30 dark:border-[#2A8FC2]/30">
                                    {{ $pCategory }}
                                </span>

                                @if ($hasSale)
                                    @php
                                        $pDiscountPct = round((((float)$pPrice - (float)$pSalePrice) / (float)$pPrice) * 100);
                                        $pDiscountBadgeText = $pDiscountPct > 0 
                                            ? (app()->getLocale() === 'ar' ? "خصم {$pDiscountPct}%" : "-{$pDiscountPct}% OFF")
                                            : (app()->getLocale() === 'ar' ? 'عرض خاص' : 'SALE');
                                    @endphp
                                    <div class="absolute top-3 right-3 rtl:right-auto rtl:left-3 z-20 pointer-events-none">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#02131F]/90 dark:bg-[#062B49]/95 text-white shadow-xl border border-white/20 dark:border-[#2A8FC2]/40 transition-transform hover:scale-105">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#67B34A]"></span>
                                            <span class="font-mono text-[#B8D98A] font-black text-[11px] tracking-tight">{{ $pDiscountBadgeText }}</span>
                                        </span>
                                    </div>
                                @endif
                            </div>
                            <div>
                                <div class="flex items-center justify-between text-xs font-bold text-[#67B34A] mb-1">
                                    <span><i class="fa-solid fa-star text-amber-400 mr-1"></i> 4.9 (120+ Reviews)</span>
                                    <span class="text-[#031827]/50 dark:text-[#F6F5EF]/50 font-mono">60 CAPS</span>
                                </div>
                                <h3 class="text-xl font-black text-[#031827] dark:text-[#F6F5EF]">
                                    <a href="{{ route('customer.product.show', $pSlug) }}"
                                        class="hover:text-[#67B34A] transition-colors">
                                        {{ $pName }}
                                    </a>
                                </h3>
                                <p
                                    class="text-xs text-[#031827]/70 dark:text-[#F6F5EF]/70 line-clamp-2 mt-1 font-medium">
                                    {{ $pShortDesc }}
                                </p>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-[#0A4F78]/10 mt-5 space-y-3">
                            <!-- Our Science Details -->
                            <a href="{{ route('customer.science.product', $pSlug) }}"
                                class="w-full py-2 px-4 rounded-xl bg-[#0A4F78]/10 hover:bg-[#0A4F78] dark:bg-[#2A8FC2]/15 dark:hover:bg-[#2A8FC2] text-[#0A4F78] hover:text-white dark:text-[#2A8FC2] dark:hover:text-white border border-[#0A4F78]/20 dark:border-[#2A8FC2]/30 text-xs font-black uppercase tracking-wider transition-colors duration-150 flex items-center justify-center gap-2 group/btn cursor-pointer shadow-sm">
                                <i class="fa-solid fa-flask-vial group-hover/btn:rotate-12 transition-transform"></i>
                                <span>{{ app()->getLocale() === 'ar' ? 'تفاصيل العلوم والتركيبة' : 'Our Science Details' }}</span>
                                <i class="fa-solid {{ app()->getLocale() === 'ar' ? 'fa-arrow-left' : 'fa-arrow-right' }} text-[10px] opacity-70 group-hover/btn:translate-x-1 rtl:group-hover/btn:-translate-x-1 transition-transform"></i>
                            </a>

                            <!-- Product Details Direct Action -->
                            <a href="{{ route('customer.product.show', $pSlug) }}"
                                class="w-full py-2.5 px-4 rounded-xl bg-[#0A4F78]/10 hover:bg-[#0A4F78] dark:bg-[#2A8FC2]/15 dark:hover:bg-[#2A8FC2] text-[#0A4F78] hover:text-white dark:text-[#2A8FC2] dark:hover:text-white border border-[#0A4F78]/20 dark:border-[#2A8FC2]/30 text-xs font-black uppercase tracking-wider transition-colors duration-150 flex items-center justify-center gap-2 group/btn cursor-pointer shadow-sm">
                                <i class="fa-solid fa-file-waveform group-hover/btn:scale-110 transition-transform"></i>
                                <span>{{ app()->getLocale() === 'ar' ? 'عرض تفاصيل المنتج' : 'View Product Details' }}</span>
                                <i class="fa-solid {{ app()->getLocale() === 'ar' ? 'fa-arrow-left' : 'fa-arrow-right' }} text-[10px] opacity-70 group-hover/btn:translate-x-1 rtl:group-hover/btn:-translate-x-1 transition-transform"></i>
                            </a>

                            <div class="flex items-center justify-between gap-3 pt-1 flex-wrap">
                                <div class="min-w-0">
                                    @if ($hasSale)
                                        <span class="block text-[11px] font-bold text-[#031827]/40 dark:text-white/40 line-through font-mono">
                                            @currency($pPrice)
                                        </span>
                                    @endif
                                    <div class="text-xl sm:text-2xl font-black text-[#0A4F78] dark:text-[#2A8FC2]">
                                        @currency($displayPrice)
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <button onclick="BLUEZONE_WISHLIST.toggle('{{ $pSlug }}')"
                                        class="p-2.5 sm:p-3 rounded-xl border border-[#0A4F78]/30 hover:border-[#67B34A] text-[#0A4F78] dark:text-[#2A8FC2] hover:text-[#67B34A] transition-colors cursor-pointer shrink-0"
                                        title="{{ app()->getLocale() === 'ar' ? 'المفضلة' : 'Wishlist' }}">
                                        <i class="fa-solid fa-heart"></i>
                                    </button>
                                    <button onclick="BLUEZONE_CART.add('{{ $pSlug }}', 1)"
                                        class="px-4 sm:px-5 py-2.5 sm:py-3 rounded-xl bg-[#0A4F78] hover:bg-[#062B49] text-white text-xs font-black uppercase tracking-wider transition-colors duration-150 btn-sheen cursor-pointer shrink-0 whitespace-nowrap">
                                        {{ $shopCartBtnText }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

        </div>
    </div>

    @php
        $shopProductsPayload = [];
        foreach ($products ?? [] as $product) {
            $isArr = is_array($product);
            $pId = $isArr ? ($product['id'] ?? $product['slug'] ?? '') : ($product->id ?? $product->slug ?? '');
            $pSlug = $isArr ? ($product['slug'] ?? $pId) : ($product->slug ?? $pId);
            $pNameEn = $isArr ? ($product['name_en'] ?? ($product['name'] ?? '')) : ($product->name_en ?? ($product->name ?? ''));
            $pNameAr = $isArr ? ($product['name_ar'] ?? $pNameEn) : ($product->name_ar ?? $pNameEn);
            $pName = (app()->getLocale() === 'ar' && !empty($pNameAr)) ? $pNameAr : $pNameEn;
            $pCat = $isArr
                ? (app()->getLocale() === 'ar' && !empty($product['category_ar'])
                    ? $product['category_ar']
                    : ($product['category_en'] ?? ($product['category']['name'] ?? 'SUPPLEMENT')))
                : ($product->category?->name ?? ($product->category?->name_en ?? 'SUPPLEMENT'));
            $pImg = $isArr
                ? asset($product['image'] ?? 'assets/products/blue-mind.webp')
                : ($product->primary_image_url ?? asset('assets/products/blue-mind.webp'));
            $pDesc = $isArr
                ? (app()->getLocale() === 'ar' && !empty($product['short_description_ar'])
                    ? $product['short_description_ar']
                    : ($product['short_description_en'] ?? ($product['short_description'] ?? '')))
                : ($product->short_description ?? ($product->description ?? ''));
            $pPriceVal = (float) ($isArr ? ($product['price'] ?? 79) : ($product->price ?? 79));
            $pSaleRaw = $isArr ? ($product['sale_price'] ?? null) : ($product->sale_price ?? null);
            $pSaleVal = $pSaleRaw !== null ? (float) $pSaleRaw : null;

            $shopProductsPayload[] = [
                'id' => $pId,
                'slug' => $pSlug,
                'name' => $pName,
                'name_en' => $pNameEn,
                'name_ar' => $pNameAr,
                'category' => $pCat,
                'price' => $pPriceVal,
                'sale_price' => $pSaleVal,
                'rating' => (float) ($isArr ? ($product['rating'] ?? 4.9) : ($product->rating ?? 4.9)),
                'reviewsCount' => (int) ($isArr ? ($product['reviewsCount'] ?? 120) : ($product->reviews_count ?? 120)),
                'image' => $pImg,
                'description' => $pDesc,
            ];
        }
    @endphp

    <!-- Client-Side Catalog Controller Script -->
    <script>
        window.BLUEZONE_SHOP_PRODUCTS = {{ \Illuminate\Support\Js::from($shopProductsPayload) }};
        if (window.BLUEZONE_SHOP_PRODUCTS.length > 0) {
            window.BLUEZONE_PRODUCTS = window.BLUEZONE_SHOP_PRODUCTS;
        }

        let currentCategory = 'ALL';
        let currentSort = 'FEATURED';
        const isArabic = '{{ app()->getLocale() }}' === 'ar';

        function renderShopGrid() {
            const sourceProducts = (Array.isArray(window.BLUEZONE_SHOP_PRODUCTS) && window.BLUEZONE_SHOP_PRODUCTS.length)
                ? window.BLUEZONE_SHOP_PRODUCTS
                : (Array.isArray(window.BLUEZONE_PRODUCTS) ? window.BLUEZONE_PRODUCTS : []);
            if (!sourceProducts.length) return;
            const grid = document.getElementById('shop-products-grid');
            if (!grid) return;

            let list = [...sourceProducts];

            if (currentCategory !== 'ALL') {
                list = list.filter(p => String(p.category || '').toUpperCase().includes(currentCategory.toUpperCase()));
            }

            if (currentSort === 'PRICE_LOW') {
                list.sort((a, b) => Number(a.sale_price || a.price || 0) - Number(b.sale_price || b.price || 0));
            } else if (currentSort === 'PRICE_HIGH') {
                list.sort((a, b) => Number(b.sale_price || b.price || 0) - Number(a.sale_price || a.price || 0));
            } else if (currentSort === 'RATING') {
                list.sort((a, b) => Number(b.rating || 0) - Number(a.rating || 0));
            }

            grid.innerHTML = list.map(p => {
                const productSlug = p.slug || p.id;
                const pImgUrl = p.image ? (p.image.startsWith('http') || p.image.startsWith('/') ? p.image : '/' + p.image) : '/assets/products/blue-mind.webp';
                return `
          <div class="bg-white dark:bg-[#062B49] rounded-3xl p-6 border border-[#0A4F78]/15 shadow-xl flex flex-col justify-between card-hover-lift">
            <div class="space-y-4">
              <div class="aspect-square rounded-2xl overflow-hidden bg-[#031827]/5 dark:bg-[#031827]/40 flex items-center justify-center relative p-6">
                <span class="absolute top-3 left-3 text-[10px] font-extrabold uppercase tracking-widest px-2.5 py-1 rounded-full bg-[#0A4F78]/10 text-[#0A4F78] dark:bg-[#0A4F78]/40 dark:text-[#2A8FC2]">
                  ${p.category}
                </span>
                ${p.sale_price && Number(p.sale_price) < Number(p.price) ? `
                  <div class="absolute top-3 right-3 rtl:right-auto rtl:left-3 z-20 pointer-events-none">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#02131F]/90 dark:bg-[#062B49]/95 text-white shadow-xl border border-white/20 dark:border-[#2A8FC2]/40">
                      <span class="w-1.5 h-1.5 rounded-full bg-[#67B34A]"></span>
                      <span class="font-mono text-[#B8D98A] font-black text-[11px] tracking-tight">
                        ${Math.round(((Number(p.price) - Number(p.sale_price)) / Number(p.price)) * 100) > 0 ? (isArabic ? 'خصم ' + Math.round(((Number(p.price) - Number(p.sale_price)) / Number(p.price)) * 100) + '%' : '-' + Math.round(((Number(p.price) - Number(p.sale_price)) / Number(p.price)) * 100) + '% OFF') : (isArabic ? 'عرض خاص' : 'SALE')}
                      </span>
                    </span>
                  </div>
                ` : ''}
                <a href="/products/${productSlug}" class="w-full h-full flex items-center justify-center">
                  <img src="${pImgUrl}" alt="${p.name}" onerror="this.onerror=null; this.src='/assets/products/blue-mind.webp';" class="max-h-56 object-contain hover:scale-105 transition-transform" />
                </a>
              </div>
              <div>
                <div class="flex items-center justify-between text-xs font-bold text-[#67B34A] mb-1">
                  <span><i class="fa-solid fa-star text-amber-400 mr-1"></i> ${p.rating} (${p.reviewsCount} Reviews)</span>
                  <span class="text-[#031827]/50 dark:text-[#F6F5EF]/50 font-mono">60 CAPS</span>
                </div>
                <h3 class="text-xl font-black text-[#031827] dark:text-[#F6F5EF]">
                  <a href="/products/${productSlug}" class="hover:text-[#67B34A] transition-colors">
                    ${p.name}
                  </a>
                </h3>
                <p class="text-xs text-[#031827]/70 dark:text-[#F6F5EF]/70 line-clamp-2 mt-1 font-medium">
                  ${p.description}
                </p>
              </div>
            </div>

            <div class="pt-4 border-t border-[#0A4F78]/10 mt-5 space-y-3">
              <!-- Our Science Details (Commented out for future use)
              <a href="/our-science/${productSlug}" 
                 class="w-full py-2.5 px-4 rounded-xl bg-[#0A4F78]/10 hover:bg-[#0A4F78] dark:bg-[#2A8FC2]/15 dark:hover:bg-[#2A8FC2] text-[#0A4F78] hover:text-white dark:text-[#2A8FC2] dark:hover:text-white border border-[#0A4F78]/20 dark:border-[#2A8FC2]/30 text-xs font-black uppercase tracking-wider transition-colors duration-150 flex items-center justify-center gap-2 group/btn cursor-pointer shadow-sm">
                <i class="fa-solid fa-flask-vial group-hover/btn:rotate-12 transition-transform"></i>
                <span>${isArabic ? 'تفاصيل العلوم والتركيبة' : 'Our Science Details'}</span>
                <i class="fa-solid ${isArabic ? 'fa-arrow-left' : 'fa-arrow-right'} text-[10px] opacity-70 group-hover/btn:translate-x-1 rtl:group-hover/btn:-translate-x-1 transition-transform"></i>
              </a>
              -->

              <!-- Product Details Direct Action -->
              <a href="/products/${productSlug}" 
                 class="w-full py-2.5 px-4 rounded-xl bg-[#0A4F78]/10 hover:bg-[#0A4F78] dark:bg-[#2A8FC2]/15 dark:hover:bg-[#2A8FC2] text-[#0A4F78] hover:text-white dark:text-[#2A8FC2] dark:hover:text-white border border-[#0A4F78]/20 dark:border-[#2A8FC2]/30 text-xs font-black uppercase tracking-wider transition-colors duration-150 flex items-center justify-center gap-2 group/btn cursor-pointer shadow-sm">
                <i class="fa-solid fa-file-waveform group-hover/btn:scale-110 transition-transform"></i>
                <span>${isArabic ? 'عرض تفاصيل المنتج' : 'View Product Details'}</span>
                <i class="fa-solid ${isArabic ? 'fa-arrow-left' : 'fa-arrow-right'} text-[10px] opacity-70 group-hover/btn:translate-x-1 rtl:group-hover/btn:-translate-x-1 transition-transform"></i>
              </a>

              <div class="flex items-center justify-between gap-3 pt-1 flex-wrap">
                <div class="min-w-0">
                  ${p.sale_price && Number(p.sale_price) < Number(p.price) ? `<span class="block text-[11px] font-bold text-[#031827]/40 dark:text-white/40 line-through font-mono">$${Number(p.price).toFixed(2)}</span>` : ''}
                  <div class="text-xl sm:text-2xl font-black text-[#0A4F78] dark:text-[#2A8FC2]">
                    $${(p.sale_price && Number(p.sale_price) < Number(p.price) ? Number(p.sale_price) : Number(p.price)).toFixed(2)}
                  </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                  <button onclick="BLUEZONE_WISHLIST.toggle('${productSlug}')" class="p-2.5 sm:p-3 rounded-xl border border-[#0A4F78]/30 hover:border-[#67B34A] text-[#0A4F78] dark:text-[#2A8FC2] hover:text-[#67B34A] transition-colors cursor-pointer shrink-0" title="${isArabic ? 'المفضلة' : 'Wishlist'}">
                    <i class="fa-solid fa-heart"></i>
                  </button>
                  <button onclick="BLUEZONE_CART.add('${productSlug}', 1)" class="px-4 sm:px-5 py-2.5 sm:py-3 rounded-xl bg-[#0A4F78] hover:bg-[#062B49] text-white text-xs font-black uppercase tracking-wider transition-colors duration-150 btn-sheen cursor-pointer shrink-0 whitespace-nowrap">
                    ${isArabic ? '{{ addslashes(\App\Models\Setting::get("btn_quick_add_text_ar", "أضف للسلة")) }}' : '{{ addslashes(\App\Models\Setting::get("btn_quick_add_text_en", "ADD TO CART")) }}'}
                  </button>
                </div>
              </div>
            </div>
          </div>
        `;
            }).join('');
        }

        function filterShopCategory(cat) {
            currentCategory = cat;
            const btns = document.querySelectorAll('#shop-category-tabs .shop-cat-btn');
            btns.forEach(b => {
                if (b.textContent.trim().toUpperCase() === cat.toUpperCase()) {
                    b.className =
                        'shop-cat-btn px-4 py-2 rounded-xl text-xs uppercase font-extrabold tracking-wider bg-[#0A4F78] text-white cursor-pointer transition-colors duration-150';
                } else {
                    b.className =
                        'shop-cat-btn px-4 py-2 rounded-xl text-xs uppercase font-extrabold tracking-wider bg-transparent text-[#031827] dark:text-white border border-[#0A4F78]/20 hover:border-[#0A4F78] cursor-pointer transition-colors duration-150';
                }
            });
            renderShopGrid();
        }

        function sortShopProducts(val) {
            currentSort = val;
            renderShopGrid();
        }

        document.addEventListener('DOMContentLoaded', () => {
            if (Array.isArray(window.BLUEZONE_SHOP_PRODUCTS) && window.BLUEZONE_SHOP_PRODUCTS.length) {
                window.BLUEZONE_PRODUCTS = window.BLUEZONE_SHOP_PRODUCTS;
            }
        });
    </script>
</x-layouts.customer>
