<?php if (session_status() !== PHP_SESSION_ACTIVE) session_start();
// grab old registration input (if any) and clear it so values persist after redirect
$reg_old = [];
if (!empty($_SESSION['reg_old'])) {
    $reg_old = $_SESSION['reg_old'];
    unset($_SESSION['reg_old']);
}
// determine if we should auto-open the modal and which tab
$auto_open_modal = '';
$login_success_banner = false;
$reg_success_msg = '';
if (!empty($_SESSION['login_success'])) {
    $login_success_banner = true;
    unset($_SESSION['login_success']);
} elseif (!empty($_SESSION['login_error'])) {
    $auto_open_modal = 'login';
} elseif (!empty($_SESSION['reg_success'])) {
    $reg_success_msg = $_SESSION['reg_success'];
    $auto_open_modal = 'login';
    unset($_SESSION['reg_success']);
} elseif (!empty($_SESSION['reg_errors'])) {
    $auto_open_modal = 'register';
} elseif (!empty($_SESSION['account_err']) || !empty($_SESSION['account_msg'])) {
    // open account tab only if user is logged in
    if (!empty($_SESSION['user'])) $auto_open_modal = 'account';
}
?>
<div class="header">
    <div class="logo">
        <a href="/index.php"><img src="/assets/img/logo.jpg" alt="Logo"></a>
    </div>

    <div class="menu">
        <a href="/pages/products.php">SẢN PHẨM</a>
        <a href="/pages/products.php?category=Nam">NAM</a>
        <a href="/pages/products.php?category=Nữ">NỮ</a>
        <a href="/pages/products.php?sale=1">SALE OFF</a>
    </div>

    <form class="search-box" action="/pages/products.php" method="get" onsubmit="return submitSearchFromBox()">
        <input id="searchInput" name="search" type="text" placeholder="Tìm kiếm..." autocomplete="off">
        <button class="search-btn" type="submit" title="Tìm kiếm">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="7"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
        </button>
        <div class="search-suggestions" id="searchSuggestions" aria-hidden="true"></div>
    </form>

    <div class="header-right">
        <a href="/pages/cart.php" class="icon-btn" title="Giỏ hàng">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M6 6h15l-1.5 9h-13z"></path>
                <circle cx="9" cy="20" r="1"></circle>
                <circle cx="18" cy="20" r="1"></circle>
            </svg>
        </a>

        <?php if (!empty($_SESSION['user']) && !empty($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin'): ?>
            <?php
            // compute lightweight admin notification counts (orders and promotions)
            $adminNotifTotal = 0;
            try {
                $cfgPath = __DIR__ . '/../config.php';
                if (file_exists($cfgPath)) {
                    require_once $cfgPath;
                    if (!empty($conn)) {
                        $orderRes = $conn->query("SELECT status, COUNT(*) AS cnt FROM orders GROUP BY status");
                        if ($orderRes) {
                            while ($or = $orderRes->fetch_assoc()) {
                                $s = strtolower(trim($or['status'] ?? ''));
                                if (in_array($s, ['pending', 'processing', 'shipping'])) {
                                    $adminNotifTotal += intval($or['cnt']);
                                }
                            }
                        }
                    }
                }
            } catch (Exception $e) {
                // ignore DB errors for navbar rendering
            }
            ?>
            <a href="/pages/admin/dashboard.php" class="icon-btn" title="Admin Dashboard" style="position:relative;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                    <line x1="9" y1="3" x2="9" y2="21"></line>
                    <line x1="3" y1="9" x2="21" y2="9"></line>
                </svg>
                <?php if ($adminNotifTotal > 0): ?>
                    <span class="admin-badge" style="position:absolute;top:-6px;right:-6px;display:inline-block;background:#dc3545;color:#fff;border-radius:12px;padding:2px 6px;font-size:11px;line-height:1;"><?php echo $adminNotifTotal; ?></span>
                <?php endif; ?>
            </a>
        <?php endif; ?>

        <?php if (!empty($_SESSION['user'])): ?>
            <a href="/pages/my_orders.php" class="icon-btn" title="Đơn hàng của tôi">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 2h12a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2z"></path>
                    <path d="M10 7h4"></path>
                    <path d="M10 11h4"></path>
                    <path d="M10 15h4"></path>
                </svg>
            </a>
            <button id="accountBtn" class="icon-btn" title="Tài khoản" aria-haspopup="dialog" aria-controls="accountModal"><?php echo htmlspecialchars($_SESSION['user']['name']); ?></button>
            <a href="/pages/logout.php" class="icon-btn logout-btn" title="Đăng xuất" onclick="return confirm('Bạn có chắc muốn đăng xuất?');">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
            </a>
        <?php else: ?>
            <button id="accountBtn" class="icon-btn" title="Tài khoản" aria-haspopup="dialog" aria-controls="accountModal">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
            </button>
        <?php endif; ?>
    </div>
</div>

<!-- Success Banner -->
<?php if ($login_success_banner): ?>
    <div id="successBanner" class="success-banner">
        <span>Đăng nhập thành công!</span>
        <button class="banner-close" onclick="document.getElementById('successBanner').style.display='none';">×</button>
    </div>
<?php endif; ?>

<!-- Account Modal (login / register) -->
<div id="accountModal" class="account-modal" role="dialog" aria-hidden="true" style="display:none;">
    <div class="account-modal-inner">
        <button class="modal-close" id="modalClose">×</button>
        <?php if (!empty($_SESSION['user'])):
            // ensure we have up-to-date user info; try to fetch phone from DB if missing
            $user = $_SESSION['user'];
            if (empty($user['phone'])) {
                $cfgPath = __DIR__ . '/../config.php';
                if (file_exists($cfgPath)) {
                    require_once $cfgPath;
                    if (!empty($conn) && !empty($user['id'])) {
                        $stmt = $conn->prepare('SELECT name,email,phone FROM users WHERE id = ? LIMIT 1');
                        $stmt->bind_param('i', $user['id']);
                        if ($stmt->execute()) {
                            $res = $stmt->get_result();
                            if ($r = $res->fetch_assoc()) {
                                $user = array_merge($user, $r);
                                $_SESSION['user'] = $user;
                            }
                        }
                        $stmt->close();
                    }
                }
            }
        ?>
            <h2>Tài khoản của bạn</h2>
            <?php if (!empty($_SESSION['account_msg'])): ?>
                <div class="msg success"><?php echo htmlspecialchars($_SESSION['account_msg']);
                                            unset($_SESSION['account_msg']); ?></div>
            <?php endif; ?>
            <?php if (!empty($_SESSION['account_err'])): ?>
                <div class="msg error"><?php echo htmlspecialchars($_SESSION['account_err']);
                                        unset($_SESSION['account_err']); ?></div>
            <?php endif; ?>

            <form action="/pages/account_update.php" method="post" class="auth-form">
                <label>Họ tên</label>
                <input type="text" name="name" required value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>">
                <label>Email</label>
                <input type="email" name="email" required value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                <label>Số điện thoại</label>
                <input type="text" name="phone" required value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                <label>Mật khẩu hiện tại (bắt buộc để xác nhận thay đổi)</label>
                <input type="password" name="current_password" required>
                <label>Mật khẩu mới (để trống nếu không đổi)</label>
                <input type="password" name="new_password">
                <label>Xác nhận mật khẩu mới</label>
                <input type="password" name="new_confirm">
                <button type="submit" class="btn">Cập nhật thông tin</button>
            </form>

            <button type="button" class="btn btn-danger" onclick="openDeleteConfirm()">Xóa tài khoản</button>

            <!-- Delete Account Modal -->
            <div id="deleteConfirmModal" class="delete-confirm-modal" style="display:none;">
                <div class="delete-confirm-inner">
                    <h3>Xác nhận xóa tài khoản</h3>
                    <p>Hành động này không thể hoàn tác. Vui lòng nhập mật khẩu để xác nhận.</p>
                    <form action="/pages/delete_account.php" method="post" onsubmit="return validateDeletePassword();">
                        <label>Mật khẩu</label>
                        <input type="password" id="deletePassword" name="password_confirm" required>
                        <div class="delete-buttons">
                            <button type="button" class="btn btn-cancel" onclick="closeDeleteConfirm()">Hủy</button>
                            <button type="submit" class="btn btn-danger">Xóa tài khoản</button>
                        </div>
                    </form>
                </div>
            </div>

        <?php else: ?>

            <div class="account-tabs">
                <button class="tab-btn active" data-tab="login">Đăng nhập</button>
                <button class="tab-btn" data-tab="register">Đăng ký</button>
            </div>

            <div class="tab-content" id="login">
                <?php if (!empty($reg_success_msg)): ?>
                    <div class="msg success"><?php echo htmlspecialchars($reg_success_msg); ?></div>
                <?php endif; ?>
                <?php if (!empty($_SESSION['login_success'])): ?>
                    <div class="msg success"><?php echo htmlspecialchars($_SESSION['login_success']);
                                                unset($_SESSION['login_success']); ?></div>
                <?php endif; ?>
                <?php if (!empty($_SESSION['login_error'])): ?>
                    <div class="msg error"><?php echo htmlspecialchars($_SESSION['login_error']);
                                            unset($_SESSION['login_error']); ?></div>
                <?php endif; ?>
                <form action="/pages/login_action.php" method="post" class="auth-form">
                    <label>Email</label>
                    <input type="email" name="email" required autocomplete="off">
                    <label>Mật khẩu</label>
                    <input type="password" name="password" required autocomplete="off">
                    <button type="submit" class="btn">Đăng nhập</button>
                    <button type="button" class="text-link" onclick="openForgotModal()">Quên mật khẩu?</button>
                </form>
            </div>

            <div class="tab-content" id="register" style="display:none;">
                <?php if (!empty($_SESSION['reg_errors'])): ?>
                    <div class="msg error"><?php echo implode('<br>', array_map('htmlspecialchars', $_SESSION['reg_errors']));
                                            unset($_SESSION['reg_errors']); ?></div>
                <?php endif; ?>
                <form action="/pages/register_action.php" method="post" class="auth-form">
                    <label>Họ tên</label>
                    <input type="text" name="name" required>
                    <label>Email (tên đăng nhập)</label>
                    <input type="email" name="email" required autocomplete="off">
                    <label>Số điện thoại</label>
                    <input type="text" name="phone" required>
                    <label>Mật khẩu</label>
                    <input type="password" name="password" required autocomplete="off">
                    <label>Xác nhận mật khẩu</label>
                    <input type="password" name="confirm" required autocomplete="off">
                    <button type="submit" class="btn">Đăng ký</button>
                </form>
            </div>

        <?php endif; ?>
    </div>
</div>

<!-- Forgot Password Mock Modal -->
<div id="forgotModal" class="account-modal" role="dialog" aria-hidden="true" style="display:none;">
    <div class="account-modal-inner forgot-modal-inner">
        <button class="modal-close" onclick="closeForgotModal()">×</button>
        <h2>Quên mật khẩu (giả lập)</h2>
        <p class="forgot-desc">Nhập email đã đăng ký để nhận hướng dẫn đặt lại mật khẩu giả lập. Không có email nào được gửi.</p>
        <div class="auth-form">
            <label>Email đăng ký</label>
            <input type="email" name="forgot_email" placeholder="you@example.com" required>
            <button type="button" class="btn" onclick="submitForgotMock()">Gửi yêu cầu (giả lập)</button>
            <p class="forgot-note">Đây chỉ là mô phỏng để minh họa luồng khôi phục mật khẩu.</p>
        </div>
    </div>
</div>

<script>
    const searchInput = document.getElementById('searchInput');
    const suggestionsBox = document.getElementById('searchSuggestions');
    let suggestTimeout = null;
    let activeIndex = -1;

    function renderSuggestions(items) {
        activeIndex = -1;
        if (!items || items.length === 0) {
            suggestionsBox.innerHTML = '';
            suggestionsBox.style.display = 'none';
            suggestionsBox.setAttribute('aria-hidden', 'true');
            return;
        }
        suggestionsBox.style.display = 'block';
        suggestionsBox.setAttribute('aria-hidden', 'false');
        suggestionsBox.innerHTML = items.map((it, idx) => {
            let name = (typeof it === 'string') ? it : (it.name || '');
            let safeName = escapeHtml(name);
            return '<div class="suggest-item" data-value="' + safeName + '" data-index="' + idx + '" role="option" tabindex="-1">' + safeName + '</div>';
        }).join('');
    }

    function escapeHtml(s) {
        return String(s).replace(/[&<>\"']/g, function(c) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": "&#39;"
            } [c];
        });
    }

    function fetchSuggestions(q) {
        if (!q || q.length < 1) {
            renderSuggestions([]);
            return;
        }
        // Try multiple candidate URLs so the endpoint resolves whether we're on root or inside /pages/
        const candidates = [
            new URL('pages/search_suggest.php', window.location.href).href,
            new URL('../pages/search_suggest.php', window.location.href).href,
            new URL('/pages/search_suggest.php', window.location.origin).href
        ];

        let tried = 0;

        function tryNext() {
            if (tried >= candidates.length) {
                renderSuggestions([]);
                return;
            }
            const url = candidates[tried++] + '?q=' + encodeURIComponent(q);
            fetch(url, {
                    cache: 'no-cache'
                })
                .then(r => {
                    if (!r.ok) throw new Error('no');
                    return r.json();
                })
                .then(data => {
                    renderSuggestions(data);
                })
                .catch(() => {
                    tryNext();
                });
        }
        tryNext();
    }

    searchInput.addEventListener('input', function() {
        clearTimeout(suggestTimeout);
        suggestTimeout = setTimeout(() => fetchSuggestions(this.value.trim()), 180);
    });

    suggestionsBox.addEventListener('click', function(e) {
        const t = e.target.closest('.suggest-item');
        if (t) {
            searchInput.value = t.getAttribute('data-value');
            // submit form
            const form = searchInput.closest('form');
            if (form) form.submit();
        }
    });

    // Keyboard navigation for suggestions
    function updateActive(idx) {
        const items = suggestionsBox.querySelectorAll('.suggest-item');
        if (!items || items.length === 0) return;
        // remove previous
        items.forEach(it => it.classList.remove('active'));
        if (idx < 0) {
            activeIndex = -1;
            return;
        }
        if (idx >= items.length) idx = items.length - 1;
        const el = items[idx];
        if (el) {
            el.classList.add('active');
            el.scrollIntoView({
                block: 'nearest'
            });
            activeIndex = idx;
        }
    }

    searchInput.addEventListener('keydown', function(e) {
        const items = suggestionsBox.querySelectorAll('.suggest-item');
        if (!items || items.length === 0) return;
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            updateActive(activeIndex + 1);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            updateActive(activeIndex - 1);
        } else if (e.key === 'Enter') {
            if (activeIndex >= 0) {
                e.preventDefault();
                const el = suggestionsBox.querySelector('.suggest-item.active');
                if (el) {
                    searchInput.value = el.getAttribute('data-value');
                    const form = searchInput.closest('form');
                    if (form) form.submit();
                }
            }
        } else if (e.key === 'Escape') {
            suggestionsBox.style.display = 'none';
            suggestionsBox.setAttribute('aria-hidden', 'true');
            activeIndex = -1;
        }
    });

    // allow click on suggestion to set active index (visual)
    suggestionsBox.addEventListener('mouseover', function(e) {
        const t = e.target.closest('.suggest-item');
        if (t && t.hasAttribute('data-index')) {
            updateActive(parseInt(t.getAttribute('data-index')));
        }
    });

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.search-box')) {
            suggestionsBox.style.display = 'none';
            suggestionsBox.setAttribute('aria-hidden', 'true');
        }
    });

    function submitSearchFromBox() {
        // allow normal submit
        return true;
    }
</script>
<script>
    // Modal open/close and tab switching
    (() => {
        const accountBtn = document.getElementById('accountBtn');
        const modal = document.getElementById('accountModal');
        const close = document.getElementById('modalClose');
        const tabs = modal ? modal.querySelectorAll('.tab-btn') : [];

        function openModal(tab) {
            if (!modal) return;
            modal.style.display = 'flex';
            modal.setAttribute('aria-hidden', 'false');
            if (tab) switchTab(tab);
            // focus a relevant input for convenience
            try {
                if (tab === 'login') {
                    const el = modal.querySelector('input[name="email"]') || modal.querySelector('input[name="password"]');
                    if (el) el.focus();
                } else if (tab === 'register') {
                    const el = modal.querySelector('input[name="name"]') || modal.querySelector('#register input');
                    if (el) el.focus();
                } else if (tab === 'account') {
                    const el = modal.querySelector('input[name="current_password"]');
                    if (el) el.focus();
                }
            } catch (err) {
                // ignore
            }
        }

        function closeModal() {
            if (!modal) return;
            modal.style.display = 'none';
            modal.setAttribute('aria-hidden', 'true');
        }

        function switchTab(name) {
            if (!modal) return;
            modal.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            modal.querySelectorAll('.tab-content').forEach(c => c.style.display = 'none');
            const btn = modal.querySelector('.tab-btn[data-tab="' + name + '"]');
            if (btn) btn.classList.add('active');
            const tabc = modal.querySelector('#' + name);
            if (tabc) tabc.style.display = 'block';
        }

        if (accountBtn) accountBtn.addEventListener('click', () => openModal(<?php echo !empty($_SESSION['user']) ? "'account'" : "'login'"; ?>));
        if (close) close.addEventListener('click', closeModal);
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeModal();
        });
        document.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });

        if (tabs) {
            tabs.forEach(t => t.addEventListener('click', () => switchTab(t.getAttribute('data-tab'))));
        }

        // Auto-open modal/tab if server requested (login error, register errors, or account messages)
        <?php if (!empty($auto_open_modal)): ?>
            // defer to ensure DOM is ready inside this IIFE
            openModal('<?php echo $auto_open_modal; ?>');
        <?php endif; ?>
    })();

    // Delete account confirmation modal functions
    function openDeleteConfirm() {
        const modal = document.getElementById('deleteConfirmModal');
        if (modal) {
            modal.style.display = 'flex';
            document.getElementById('deletePassword').focus();
        }
    }

    function closeDeleteConfirm() {
        const modal = document.getElementById('deleteConfirmModal');
        if (modal) {
            modal.style.display = 'none';
            document.getElementById('deletePassword').value = '';
        }
    }

    function validateDeletePassword() {
        // Just let the form submit to the server
        return true;
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('deleteConfirmModal');
            if (modal && modal.style.display !== 'none') {
                closeDeleteConfirm();
            }
        }
    });

    // Auto-hide success banner after 3 seconds
    document.addEventListener('DOMContentLoaded', function() {
        const banner = document.getElementById('successBanner');
        if (banner) {
            setTimeout(function() {
                banner.style.transition = 'opacity 0.3s ease-out';
                banner.style.opacity = '0';
                setTimeout(function() {
                    banner.style.display = 'none';
                }, 300);
            }, 3000);
        }
    });

    // Forgot password mock modal
    function openForgotModal() {
        const modal = document.getElementById('forgotModal');
        if (modal) {
            modal.style.display = 'flex';
            modal.setAttribute('aria-hidden', 'false');
            const input = modal.querySelector('input[name="forgot_email"]');
            if (input) input.focus();
        }
    }

    function closeForgotModal() {
        const modal = document.getElementById('forgotModal');
        if (modal) {
            modal.style.display = 'none';
            modal.setAttribute('aria-hidden', 'true');
        }
    }

    function submitForgotMock() {
        const modal = document.getElementById('forgotModal');
        const email = modal ? modal.querySelector('input[name="forgot_email"]') : null;
        if (!email || !email.value.trim()) {
            alert('Vui lòng nhập email đăng ký.');
            return;
        }
        alert('Yêu cầu đặt lại mật khẩu (giả lập) đã được tạo. Không có email nào được gửi.');
        closeForgotModal();
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const fmodal = document.getElementById('forgotModal');
            if (fmodal && fmodal.style.display !== 'none') closeForgotModal();
        }
    });
</script>