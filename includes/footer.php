</main>
<footer class="footer">
    <div class="container footer-grid">
        <div class="footer-about">
            <a class="brand" href="<?= url('index.php') ?>">
                <span class="brand-mark" aria-hidden="true"><span>ت</span></span>
                <span class="brand-text"><?= APP_NAME ?><small>لخدمات ضيوف الرحمن</small></span>
            </a>
            <p>منصة وسيطة تجمع الخدمات المجانية التي تقدمها الجهات غير الربحية في مكة المكرمة، ليصل إليها الحاج ويحجزها من مكان واحد.</p>
        </div>
        <nav aria-label="روابط المنصة">
            <h4>المنصة</h4>
            <a href="<?= url('index.php') ?>">الرئيسية</a>
            <a href="<?= url('services.php') ?>">تصفح الخدمات</a>
            <a href="<?= url('auth/login.php') ?>">تسجيل الدخول</a>
            <a href="<?= url('auth/register.php') ?>">حساب حاج جديد</a>
        </nav>
        <nav aria-label="التصنيفات">
            <h4>التصنيفات</h4>
            <?php foreach (CATEGORIES as $key => $label): ?>
                <a href="<?= url('services.php?category=' . $key) ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </nav>
        <div>
            <h4>للجهات</h4>
            <p>جمعية أو جهة حكومية أو صحية تقدّم خدمة لضيوف الرحمن؟ سجّل جهتك وأضف خدماتك بعد اعتمادها.</p>
            <a class="btn btn-gold btn-sm" href="<?= url('auth/register.php?type=org') ?>">سجّل جهتك</a>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>© <?= date('Y') ?> <?= APP_NAME ?></span>
        <span>مشروع تخرج جماعي · دبلوم البرمجة وعلوم الحاسب · جامعة أم القرى</span>
    </div>
</footer>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
