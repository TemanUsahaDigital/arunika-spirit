document.addEventListener('DOMContentLoaded', function() {
    var menuToggle = document.getElementById('menuToggle');
    var navLinks = document.getElementById('navLinks');
    var navbar = document.getElementById('navbar');
    var scrollTopBtn = document.getElementById('scrollTop');

    if (menuToggle && navLinks) {
        menuToggle.addEventListener('click', function() {
            menuToggle.classList.toggle('active');
            navLinks.classList.toggle('active');
        });

        navLinks.querySelectorAll('a').forEach(function(link) {
            link.addEventListener('click', function() {
                menuToggle.classList.remove('active');
                navLinks.classList.remove('active');
            });
        });
    }

    window.addEventListener('scroll', function() {
        if (navbar) {
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        }

        if (scrollTopBtn) {
            if (window.scrollY > 400) {
                scrollTopBtn.classList.add('visible');
            } else {
                scrollTopBtn.classList.remove('visible');
            }
        }
    }, { passive: true });

    if (scrollTopBtn) {
        scrollTopBtn.addEventListener('click', function() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    document.querySelectorAll('a[href^="#"]').forEach(function(anchor) {
        anchor.addEventListener('click', function(e) {
            var href = this.getAttribute('href');
            if (!href || href === '#' || href.length < 2) return;
            try {
                var target = document.querySelector(href);
            } catch (err) {
                return;
            }
            if (target) {
                e.preventDefault();
                var offset = navbar ? navbar.offsetHeight : 0;
                var top = target.getBoundingClientRect().top + window.pageYOffset - offset;
                window.scrollTo({ top: top, behavior: 'smooth' });
            }
        });
    });

    function initFilter() {
        var filterBtns = document.querySelectorAll('.catalog-filter-btn');
        var catalogCards = document.querySelectorAll('.catalog-card[data-category]');

        if (filterBtns.length > 0 && catalogCards.length > 0) {
            filterBtns.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    filterBtns.forEach(function(b) { b.classList.remove('active'); });
                    btn.classList.add('active');

                    var filter = btn.getAttribute('data-filter');
                    catalogCards.forEach(function(card) {
                        if (filter === 'all' || card.getAttribute('data-category') === filter) {
                            card.classList.remove('hidden');
                        } else {
                            card.classList.add('hidden');
                        }
                    });
                });
            });
        }
    }

    function initAnimations() {
        if ('IntersectionObserver' in window) {
            var observerOptions = { threshold: 0.1, rootMargin: '0px 0px -50px 0px' };
            var observer = new IntersectionObserver(function(entries) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, observerOptions);

            document.querySelectorAll('.catalog-card, .value-item, .about-grid, .contact-grid, .about-mission-item, .about-story-content').forEach(function(el) {
                if (!el.classList.contains('is-visible')) {
                    el.classList.add('animate-on-scroll');
                    observer.observe(el);
                }
            });
        }
    }

    initFilter();
    initAnimations();
    initArunikaOrderSystem();

    function initArunikaOrderSystem() {
        var WA_NUMBER = '6281313483919';
        var STORAGE_KEY = 'arunika_cart_v1';
        var cart = [];

        try {
            var saved = localStorage.getItem(STORAGE_KEY);
            if (saved) cart = JSON.parse(saved) || [];
        } catch (e) {
            cart = [];
        }

        function saveCart() {
            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify(cart));
            } catch (e) {}
        }

        function parsePrice(text) {
            var digits = (text || '').replace(/[^0-9]/g, '');
            return parseInt(digits, 10) || 0;
        }

        function formatRupiah(num) {
            return 'Rp ' + num.toLocaleString('id-ID');
        }

        function getTotalQty() {
            return cart.reduce(function(sum, item) { return sum + item.qty; }, 0);
        }

        function getTotalPrice() {
            return cart.reduce(function(sum, item) { return sum + (item.price * item.qty); }, 0);
        }

        function addItemToCart(title, size, price) {
            var key = title + '__' + size;
            var existing = null;
            for (var i = 0; i < cart.length; i++) {
                if (cart[i].key === key) {
                    existing = cart[i];
                    break;
                }
            }
            if (existing) {
                existing.qty += 1;
            } else {
                cart.push({ key: key, title: title, size: size, price: price, qty: 1 });
            }
            saveCart();
            updateFloatingCart();
            openCartModal();
        }

        function changeItemQty(key, delta) {
            for (var i = 0; i < cart.length; i++) {
                if (cart[i].key === key) {
                    cart[i].qty += delta;
                    if (cart[i].qty <= 0) {
                        cart.splice(i, 1);
                    }
                    break;
                }
            }
            saveCart();
            updateFloatingCart();
            if (cart.length === 0) {
                closeCartModal();
            } else {
                renderModalContents();
            }
        }

        // Enhance all catalog cards on Home & Catalog pages
        var cards = document.querySelectorAll('.catalog-card');
        cards.forEach(function(card) {
            var infoEl = card.querySelector('.catalog-card-info');
            var titleEl = card.querySelector('.catalog-card-title');
            var priceEl = card.querySelector('.catalog-card-price');
            var catEl = card.querySelector('.catalog-card-category');
            var overlayBtn = card.querySelector('.overlay .btn');
            if (!infoEl || !titleEl || !priceEl) return;

            var title = titleEl.textContent.trim();
            var price = parsePrice(priceEl.textContent);
            var catText = ((card.getAttribute('data-category') || '') + ' ' + (catEl ? catEl.textContent : '')).toLowerCase();
            var isAccessory = catText.indexOf('access') !== -1;
            var selectedSize = isAccessory ? 'All Size' : 'L';

            var controls = document.createElement('div');
            controls.className = 'as-card-controls';

            if (isAccessory) {
                controls.innerHTML =
                    '<div class="as-size-static">Ukuran: All Size</div>' +
                    '<button type="button" class="as-order-btn">+ Pilih &amp; Format Order WA</button>';
            } else {
                controls.innerHTML =
                    '<div class="as-size-label"><span>Pilih Ukuran</span><span class="as-size-picked">Size L</span></div>' +
                    '<div class="as-size-row">' +
                        '<button type="button" class="as-size-btn" data-size="S">S</button>' +
                        '<button type="button" class="as-size-btn" data-size="M">M</button>' +
                        '<button type="button" class="as-size-btn active" data-size="L">L</button>' +
                        '<button type="button" class="as-size-btn" data-size="XL">XL</button>' +
                    '</div>' +
                    '<button type="button" class="as-order-btn">+ Pilih &amp; Format Order WA</button>';

                var sizeBtns = controls.querySelectorAll('.as-size-btn');
                var pickedLabel = controls.querySelector('.as-size-picked');
                sizeBtns.forEach(function(sBtn) {
                    sBtn.addEventListener('click', function(ev) {
                        ev.stopPropagation();
                        sizeBtns.forEach(function(b) { b.classList.remove('active'); });
                        sBtn.classList.add('active');
                        selectedSize = sBtn.getAttribute('data-size');
                        if (pickedLabel) pickedLabel.textContent = 'Size ' + selectedSize;
                    });
                });
            }

            var orderBtn = controls.querySelector('.as-order-btn');
            if (orderBtn) {
                orderBtn.addEventListener('click', function(ev) {
                    ev.preventDefault();
                    ev.stopPropagation();
                    addItemToCart(title, selectedSize, price);
                });
            }

            if (overlayBtn) {
                overlayBtn.textContent = 'Pilih & Order WA';
                overlayBtn.addEventListener('click', function(ev) {
                    ev.preventDefault();
                    ev.stopPropagation();
                    addItemToCart(title, selectedSize, price);
                });
            }

            infoEl.appendChild(controls);
        });

        // Inject Floating Cart Button + Order Modal into body
        var floatingBtn = document.createElement('button');
        floatingBtn.type = 'button';
        floatingBtn.className = 'as-floating-cart';
        floatingBtn.innerHTML = '<span>Keranjang Order</span><span class="as-cart-count" id="asCartCount">0</span>';
        floatingBtn.addEventListener('click', openCartModal);
        document.body.appendChild(floatingBtn);

        var modalBackdrop = document.createElement('div');
        modalBackdrop.className = 'as-modal-backdrop';
        modalBackdrop.id = 'asOrderModal';
        modalBackdrop.innerHTML =
            '<div class="as-modal" role="dialog" aria-modal="true">' +
                '<div class="as-modal-header">' +
                    '<div>' +
                        '<h3>Format Order Arunika</h3>' +
                        '<p>Rincian produk &amp; ukuran otomatis rapi ke WhatsApp</p>' +
                    '</div>' +
                    '<button type="button" class="as-modal-close" id="asModalClose" aria-label="Tutup">&times;</button>' +
                '</div>' +
                '<div class="as-modal-body">' +
                    '<div class="as-cart-box">' +
                        '<div class="as-cart-box-top">' +
                            '<span>Koleksi Dipilih</span>' +
                            '<button type="button" class="as-add-more-link" id="asAddMoreBtn">+ Tambah Produk Lain</button>' +
                        '</div>' +
                        '<div id="asModalItems"></div>' +
                        '<div class="as-cart-total">' +
                            '<span>Estimasi Subtotal</span>' +
                            '<span id="asModalSubtotal">Rp 0</span>' +
                        '</div>' +
                    '</div>' +
                    '<div class="as-form-group">' +
                        '<label for="asBuyerName">Nama Penerima</label>' +
                        '<input type="text" id="asBuyerName" placeholder="Contoh: Putra / Ayu">' +
                    '</div>' +
                    '<div class="as-form-group">' +
                        '<label for="asBuyerCity">Kota / Alamat Pengiriman</label>' +
                        '<input type="text" id="asBuyerCity" placeholder="Contoh: Denpasar, Bali / Bandung">' +
                    '</div>' +
                    '<div class="as-form-group">' +
                        '<label for="asBuyerNote">Catatan Tambahan (Opsional)</label>' +
                        '<input type="text" id="asBuyerNote" placeholder="Contoh: Mohon cek stok pengiriman reguler">' +
                    '</div>' +
                    '<div class="as-preview-box">' +
                        '<div class="as-preview-label">Preview Chat Otomatis ke WA Admin:</div>' +
                        '<div class="as-preview-text" id="asWaPreview"></div>' +
                    '</div>' +
                '</div>' +
                '<div class="as-modal-footer">' +
                    '<button type="button" class="as-wa-submit" id="asSendWaBtn">' +
                        '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>' +
                        '<span>Kirim Format Order ke WhatsApp</span>' +
                    '</button>' +
                '</div>' +
            '</div>';
        document.body.appendChild(modalBackdrop);

        function buildWaMessage() {
            var name = (document.getElementById('asBuyerName').value || '').trim();
            var city = (document.getElementById('asBuyerCity').value || '').trim();
            var note = (document.getElementById('asBuyerNote').value || '').trim();

            var lines = [
                'Halo Admin *ARUNIKA SPIRIT*, saya ingin memesan produk berikut:',
                '',
                '*DETAIL PESANAN:*'
            ];

            cart.forEach(function(item, idx) {
                var sizeInfo = item.size === 'All Size' ? 'All Size' : ('Size ' + item.size);
                lines.push((idx + 1) + '. ' + item.title + ' (' + sizeInfo + ') x' + item.qty + ' — ' + formatRupiah(item.price * item.qty));
            });

            lines.push('------------------------');
            lines.push('*Estimasi Subtotal: ' + formatRupiah(getTotalPrice()) + '*');
            lines.push('_(Belum termasuk ongkos kirim dari Bandung)_');
            lines.push('');
            lines.push('*DATA PENGIRIMAN:*');
            lines.push('• Nama: ' + (name || '[Isi Nama]'));
            lines.push('• Kota / Alamat: ' + (city || '[Isi Kota / Kecamatan]'));
            if (note) {
                lines.push('• Catatan: ' + note);
            }
            lines.push('');
            lines.push('Mohon info ketersediaan stok & total ongkirnya ya. Terima kasih! 🙏');
            return lines.join('\n');
        }

        function refreshPreview() {
            var previewEl = document.getElementById('asWaPreview');
            if (previewEl) previewEl.textContent = buildWaMessage();
        }

        function renderModalContents() {
            var listEl = document.getElementById('asModalItems');
            var subEl = document.getElementById('asModalSubtotal');
            if (!listEl) return;

            listEl.innerHTML = '';
            cart.forEach(function(item) {
                var row = document.createElement('div');
                row.className = 'as-cart-item';
                var sizeLabel = item.size === 'All Size' ? 'All Size' : ('Ukuran ' + item.size);
                row.innerHTML =
                    '<div>' +
                        '<div class="as-cart-item-title">' + item.title + '</div>' +
                        '<div class="as-cart-item-meta">' + sizeLabel + ' &bull; ' + formatRupiah(item.price * item.qty) + '</div>' +
                    '</div>' +
                    '<div class="as-qty-stepper">' +
                        '<button type="button" data-action="dec">&minus;</button>' +
                        '<span>' + item.qty + '</span>' +
                        '<button type="button" data-action="inc">+</button>' +
                    '</div>';
                row.querySelector('[data-action="dec"]').addEventListener('click', function() {
                    changeItemQty(item.key, -1);
                });
                row.querySelector('[data-action="inc"]').addEventListener('click', function() {
                    changeItemQty(item.key, 1);
                });
                listEl.appendChild(row);
            });

            if (subEl) subEl.textContent = formatRupiah(getTotalPrice());
            refreshPreview();
        }

        function updateFloatingCart() {
            var total = getTotalQty();
            var countEl = document.getElementById('asCartCount');
            if (countEl) countEl.textContent = total;
            if (total > 0) {
                floatingBtn.classList.add('visible');
            } else {
                floatingBtn.classList.remove('visible');
            }
        }

        function openCartModal() {
            if (cart.length === 0) return;
            renderModalContents();
            modalBackdrop.classList.add('open');
        }

        function closeCartModal() {
            modalBackdrop.classList.remove('open');
        }

        document.getElementById('asModalClose').addEventListener('click', closeCartModal);
        document.getElementById('asAddMoreBtn').addEventListener('click', closeCartModal);
        modalBackdrop.addEventListener('click', function(e) {
            if (e.target === modalBackdrop) closeCartModal();
        });

        ['asBuyerName', 'asBuyerCity', 'asBuyerNote'].forEach(function(id) {
            var input = document.getElementById(id);
            if (input) input.addEventListener('input', refreshPreview);
        });

        document.getElementById('asSendWaBtn').addEventListener('click', function() {
            if (cart.length === 0) return;
            var msg = buildWaMessage();
            window.open('https://wa.me/' + WA_NUMBER + '?text=' + encodeURIComponent(msg), '_blank', 'noopener');
        });

        // If user clicks floating WA button while cart has items, open formatted order modal
        var waFloat = document.querySelector('.whatsapp-float');
        if (waFloat) {
            waFloat.addEventListener('click', function(e) {
                if (cart.length > 0) {
                    e.preventDefault();
                    openCartModal();
                }
            });
        }

        updateFloatingCart();
    }
});
