<?php
// شورت‌کد گردونه شانس حضوری
if (!defined('ABSPATH')) exit;

function wolh_wheel_shortcode() {
    $prizes = function_exists('wolh_get_prizes') ? wolh_get_prizes() : [
        'جایزه ۱','جایزه ۲','جایزه ۳','جایزه ۴','جایزه ۵','جایزه ۶',
        'جایزه ۷','جایزه ۸','جایزه ۹','جایزه ۱۰','جایزه ۱۱','جایزه ۱۲'
    ];
    ob_start();
    ?>
    <div id="wolh-register-form">
        <form id="wolh-form">
            <label>نام:<span style="color:red">*</span></label>
            <input type="text" name="wolh_name" required>
            <label>شماره موبایل:<span style="color:red">*</span></label>
            <input type="text" name="wolh_mobile" pattern="09[0-9]{9}" maxlength="11" required>
            <button type="submit">ثبت و ورود به گردونه</button>
            <div id="wolh-form-error" style="color:red;margin-top:10px;"></div>
        </form>
    </div>
    <div id="wolh-wheel-section" style="display:none;">
        <canvas id="wolh-wheel-canvas" width="300" height="300"></canvas>
        <button id="wolh-spin-btn" disabled>چرخش گردونه</button>
        <div id="wolh-result" style="margin-top:15px;"></div>
    </div>
    <style>
        #wolh-register-form, #wolh-wheel-section {max-width:350px;margin:auto;}
        #wolh-form input, #wolh-form button {width:100%;margin-bottom:10px;padding:8px;}
        #wolh-spin-btn {background:#0baf4c;color:#fff;border:none;padding:10px 20px;border-radius:5px;cursor:pointer;}
        #wolh-spin-btn:disabled {background:#ccc;cursor:not-allowed;}
    </style>
    <script src="https://cdn.jsdelivr.net/npm/winwheel@2.8.0/Winwheel.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('wolh-form');
        const errorDiv = document.getElementById('wolh-form-error');
        const wheelSection = document.getElementById('wolh-wheel-section');
        const spinBtn = document.getElementById('wolh-spin-btn');
        const resultDiv = document.getElementById('wolh-result');
        let userName = '';
        let userMobile = '';
        let canSpin = false;
        // فرم ثبت‌نام
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            errorDiv.textContent = '';
            const name = form.wolh_name.value.trim();
            const mobile = form.wolh_mobile.value.trim();
            if (!name) {
                errorDiv.textContent = 'لطفاً نام را وارد کنید.';
                return;
            }
            if (!/^09\d{9}$/.test(mobile)) {
                errorDiv.textContent = 'شماره موبایل معتبر نیست.';
                return;
            }
            // ارسال AJAX برای بررسی مجاز بودن چرخش
            fetch(wolh_ajax.ajax_url, {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=wolh_register&name=${encodeURIComponent(name)}&mobile=${encodeURIComponent(mobile)}`
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    userName = name;
                    userMobile = mobile;
                    canSpin = true;
                    document.getElementById('wolh-register-form').style.display = 'none';
                    wheelSection.style.display = 'block';
                    spinBtn.disabled = false;
                } else {
                    errorDiv.textContent = data.data;
                }
            });
        });
        // گردونه
        let theWheel = new Winwheel({
            'canvasId': 'wolh-wheel-canvas',
            'numSegments': 12,
            'outerRadius': 140,
            'segments': [
                <?php foreach($prizes as $i=>$prize): ?>
                {'fillStyle':'<?=($i%4==0?'#eae56f':($i%4==1?'#89f26e':($i%4==2?'#7de6ef':'#e7706f')));?>','text':'<?=esc_js($prize)?>'},
                <?php endforeach; ?>
            ],
            'animation': {
                'type': 'spinToStop',
                'duration': 5,
                'spins': 8,
                'callbackFinished': alertPrize
            }
        });
        spinBtn.addEventListener('click', function() {
            if (!canSpin) return;
            spinBtn.disabled = true;
            theWheel.startAnimation();
        });
        function alertPrize(indicatedSegment) {
            // ثبت نتیجه در سرور
            fetch(wolh_ajax.ajax_url, {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=wolh_spin&name=${encodeURIComponent(userName)}&mobile=${encodeURIComponent(userMobile)}&prize=${encodeURIComponent(indicatedSegment.text)}`
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    resultDiv.innerHTML = `<b>تبریک! شما برنده شدید:</b><br>${indicatedSegment.text}`;
                } else {
                    resultDiv.innerHTML = `<span style='color:red'>${data.data}</span>`;
                }
            });
        }
    });
    </script>
    <?php
    // لوکالایز اسکریپت برای AJAX
    add_action('wp_footer', function() {
        ?>
        <script>var wolh_ajax = {ajax_url: '<?php echo admin_url('admin-ajax.php'); ?>'};</script>
        <?php
    });
    return ob_get_clean();
}
add_shortcode('wheel_of_luck', 'wolh_wheel_shortcode');