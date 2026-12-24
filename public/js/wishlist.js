// BLUE ZONE Wishlist Manager (Vanilla JS + LocalStorage)

(function () {
  const WISHLIST_KEY = 'bluezone_wishlist';

  function getWishlist() {
    try {
      const saved = localStorage.getItem(WISHLIST_KEY);
      if (saved) {
        const parsed = JSON.parse(saved);
        if (Array.isArray(parsed)) return parsed;
      }
    } catch (e) {
      console.warn("Wishlist read error:", e);
    }
    return [];
  }

  function saveWishlist(list) {
    try {
      localStorage.setItem(WISHLIST_KEY, JSON.stringify(list || []));
    } catch (e) {
      console.warn("Wishlist save error:", e);
    }
    updateWishlistBadge();
    renderWishlistDrawer();
  }

  function updateWishlistBadge() {
    const list = getWishlist();
    const count = list.length;
    const badges = document.querySelectorAll('.wishlist-badge-count');
    badges.forEach(b => {
      b.textContent = count;
      b.style.display = count > 0 ? 'flex' : 'none';
      if (count > 0) {
        b.classList.remove('animate-badge-pop');
        requestAnimationFrame(() => {
          b.classList.add('animate-badge-pop');
        });
      }
    });
  }

  function matchesProductKey(item, key) {
    if (!item || key === undefined || key === null) return false;
    const keyStr = String(key);
    return (
      item.id === key ||
      String(item.id) === keyStr ||
      (item.slug !== undefined && item.slug !== null && String(item.slug) === keyStr)
    );
  }

  function getSearchableProducts() {
    const shopProducts = Array.isArray(window.BLUEZONE_SHOP_PRODUCTS) ? window.BLUEZONE_SHOP_PRODUCTS : [];
    const globalProducts = Array.isArray(window.BLUEZONE_PRODUCTS) ? window.BLUEZONE_PRODUCTS : [];
    if (shopProducts.length && globalProducts.length && shopProducts !== globalProducts) {
      return [...shopProducts, ...globalProducts];
    }
    return shopProducts.length ? shopProducts : globalProducts;
  }

  function toggleWishlist(productId, fallbackProduct = null) {
    let list = getWishlist();
    const existingItem = list.find(item => matchesProductKey(item, productId));
    const exists = Boolean(existingItem);

    const products = getSearchableProducts();
    const catalogProduct = products.find(p => matchesProductKey(p, productId));
    const product = catalogProduct || existingItem || fallbackProduct;
    if (!product) return;

    const isAr = document.documentElement.lang === 'ar' || document.documentElement.getAttribute('dir') === 'rtl';
    const prodName = isAr && product.name_ar ? product.name_ar : (product.name || product.name_en || '');

    if (exists) {
      list = list.filter(item => !matchesProductKey(item, productId));
      if (window.toast) {
        window.toast.info(isAr ? `تمت إزالة [${prodName}] من قائمة الرغبات` : `Removed [${prodName}] from wishlist`);
      } else if (window.BLUEZONE_APP && window.BLUEZONE_APP.showToast) {
        window.BLUEZONE_APP.showToast(`${prodName} removed from wishlist.`, 'info');
      }
    } else {
      const effectivePrice = (product.sale_price !== undefined && product.sale_price !== null && Number(product.sale_price) < Number(product.price))
        ? Number(product.sale_price)
        : Number(product.price || 0);
      list.push({
        ...product,
        id: product.id ?? product.slug ?? productId,
        slug: product.slug ?? product.id ?? productId,
        name: prodName || product.name || '',
        price: Number.isFinite(effectivePrice) ? effectivePrice : 0,
      });
      if (window.toast) {
        window.toast.success(isAr ? `تمت إضافة [${prodName}] إلى قائمة الرغبات` : `Added [${prodName}] to your wishlist`);
      } else if (window.BLUEZONE_APP && window.BLUEZONE_APP.showToast) {
        window.BLUEZONE_APP.showToast(`${prodName} added to wishlist!`, 'success');
      }
    }

    saveWishlist(list);
  }

  function isInWishlist(productId) {
    return getWishlist().some(item => matchesProductKey(item, productId));
  }

  function openWishlistDrawer() {
    const drawer = document.getElementById('wishlist-drawer');
    if (drawer) {
      drawer.classList.remove('hidden');
      drawer.classList.add('flex', 'bz-modal-open');
      if (window.BLUEZONE_APP && window.BLUEZONE_APP.lockBodyScroll) {
        window.BLUEZONE_APP.lockBodyScroll(true);
      }
    }
  }

  function closeWishlistDrawer() {
    const drawer = document.getElementById('wishlist-drawer');
    if (drawer) {
      drawer.classList.add('hidden');
      drawer.classList.remove('flex', 'bz-modal-open');
      if (window.BLUEZONE_APP && window.BLUEZONE_APP.lockBodyScroll) {
        window.BLUEZONE_APP.lockBodyScroll(false);
      }
    }
  }

  function renderWishlistDrawer() {
    const container = document.getElementById('wishlist-items-container');
    if (!container) return;

    const list = getWishlist();

    if (list.length === 0) {
      container.innerHTML = `
        <div class="text-center py-16 space-y-4">
          <svg class="w-12 h-12 text-[#0A4F78]/40 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
          <p class="text-base font-bold text-[#031827] dark:text-[#F6F5EF]">Your wishlist is currently empty.</p>
          <p class="text-xs text-[#031827]/60 dark:text-[#F6F5EF]/60 max-w-xs mx-auto">Save your favorite formulations for quick future reference.</p>
        </div>
      `;
      return;
    }

    container.innerHTML = list.map(item => {
      const itemKey = String(item.slug || item.id || '').replace(/'/g, "\\'");
      const itemPrice = Number(item.price || 0);
      return `
      <div class="flex items-center gap-4 p-4 rounded-xl bg-white dark:bg-[#062B49] border border-[#0A4F78]/15 dark:border-[#0A4F78]/30 shadow-sm">
        <div class="w-16 h-16 rounded-lg bg-[#F6F5EF] dark:bg-[#031827] p-2 flex-shrink-0 flex items-center justify-center">
          <img src="${item.image}" alt="${item.name}" onerror="BLUEZONE_APP.handleImageFallback(this)" class="w-full h-full object-contain" />
        </div>
        <div class="flex-1 min-w-0 space-y-1">
          <h4 class="text-sm font-black text-[#031827] dark:text-[#F6F5EF] truncate">${item.name}</h4>
          <p class="text-xs font-bold text-[#0A4F78] dark:text-[#2A8FC2]">$${(Number.isFinite(itemPrice) ? itemPrice : 0).toFixed(2)}</p>
          <div class="flex items-center gap-2 pt-1">
            <button onclick="BLUEZONE_CART.add('${itemKey}', 1); BLUEZONE_WISHLIST.toggle('${itemKey}');" class="px-3 py-1.5 rounded bg-[#0A4F78] hover:bg-[#062B49] text-white text-[10px] uppercase font-bold tracking-wider cursor-pointer transition-colors">
              MOVE TO CART
            </button>
            <button onclick="BLUEZONE_WISHLIST.toggle('${itemKey}')" aria-label="Remove from wishlist" class="p-1 text-red-500 hover:text-red-700 ml-auto cursor-pointer">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </button>
          </div>
        </div>
      </div>
    `;
    }).join('');
  }

  window.BLUEZONE_WISHLIST = {
    get: getWishlist,
    toggle: toggleWishlist,
    isInWishlist: isInWishlist,
    open: openWishlistDrawer,
    close: closeWishlistDrawer,
    render: renderWishlistDrawer,
    updateBadge: updateWishlistBadge
  };

  document.addEventListener('DOMContentLoaded', () => {
    updateWishlistBadge();
    renderWishlistDrawer();
  });
})();
