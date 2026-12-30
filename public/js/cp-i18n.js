/* Cinema Plus — Arabic → English UI overlay.
   The panel is authored in Arabic (the venue's language). When the visitor
   switches to English we translate the chrome at runtime: only elements whose
   entire text is a known label are replaced, so mixed sentences keep their
   markup and data (movie names, genres, customer names) stays untouched. */
(function () {
  var DICT = {
    // statuses / shared
    'الحالة': 'Status', 'المبلغ': 'Amount', 'الاسم': 'Name', 'المرجع': 'Reference',
    'الفيلم': 'Movie', 'التاريخ': 'Date', 'مدفوع': 'Paid', 'بانتظار الدفع': 'Pending',
    'داخل': 'In', 'خارج': 'Out', 'اللعبة': 'Game', 'اليوم': 'Today', 'من': 'From', 'إلى': 'To',
    'حضر': 'Checked in', 'لم يحضر': 'Not checked in', 'البند': 'Category', 'تعديل': 'Edit',
    'العنوان': 'Title', 'منشور': 'Published', 'بواسطة': 'By', 'تصفية': 'Filter', 'إلغاء': 'Cancel',
    'البريد': 'Email', 'الدور': 'Role', 'حفظ التعديلات': 'Save changes', 'حفظ': 'Save',
    'حفظ التعديل': 'Save changes', 'البيان': 'Description', 'ملاحظات': 'Notes', 'إدارة': 'Manage',
    'الوصف': 'Description', 'الطريقة': 'Method', 'التقييم': 'Rating', 'النوع': 'Type',
    'فحص': 'Look up', 'الدفع': 'Payment', 'الحضور': 'Attendance', 'الاتجاه': 'Direction',
    'المميزات': 'Includes', 'موقوف': 'Disabled', 'إغلاق': 'Close', 'البطولة': 'Tournament',
    'الشارة': 'Badge', 'عام': 'General', 'الرصيد المتوقع': 'Expected balance', 'رجوع': 'Back',
    'إضافة': 'Add', 'قيمة الحجز': 'Booking value', 'المحصَّل': 'Collected', 'المتبقي': 'Balance due',
    'أوقات العرض': 'Showtimes', 'السعة': 'Capacity', 'الجدول': 'Schedule', 'التصنيف': 'Genre',
    'حجوزات': 'Bookings', 'عدد المقيّمين': 'Votes', 'الحجم': 'Size', 'مخفي': 'Hidden',
    'تشغيل': 'Play', 'إخفاء': 'Hide', 'لوحة التحكم': 'Dashboard', 'الخزينة': 'Treasury',
    'كل التذاكر': 'All tickets', 'مقعد': 'seats', 'نسبة الإشغال': 'Occupancy', 'حذف': 'Delete',
    'مفعّل': 'Active', 'الكل': 'All', 'النظام': 'System', 'الباقات': 'Packages', 'الباقة': 'Package',
    'المقاعد': 'Seats', 'البريد الإلكتروني': 'Email', 'كلمة المرور': 'Password',

    // dashboard
    'نظرة شاملة على اليوم: الإيرادات، الحجوزات، وحالة الخزينة': 'Today at a glance: revenue, bookings and treasury status',
    'إيرادات اليوم': 'Revenue today', 'صافي الحركة النقدية اليوم': 'Net cash movement today',
    'مصروفات': 'Expenses', 'رصيد الخزينة الرئيسية': 'Treasury balance',
    'رصيد تراكمي منذ بداية التشغيل': 'Running balance since start-up',
    'دفعات بانتظار التأكيد': 'Awaiting confirmation',
    'افتح شاشة الفحص لتحصيلها ←': 'Open the scan screen to collect →',
    'حجوزات اليوم': 'Bookings today', 'حضور مؤكد': 'checked in',
    'مركز العمليات اليومي': 'Daily operations hub', 'فتح شاشة الفحص': 'Open scan screen',
    'إشغال اليوم': 'Occupancy today', 'لا توجد عروض مجدولة اليوم': 'No showtimes scheduled today',
    'أحدث الحجوزات': 'Latest bookings', 'عرض الكل': 'View all', 'لا توجد حجوزات بعد': 'No bookings yet',
    'إيرادات الأسبوع': 'Weekly revenue', 'آخر حركات الخزينة': 'Latest treasury movements',
    'دفتر الخزينة': 'Treasury ledger', 'المستخدم': 'User', 'لا توجد حركات بعد': 'No movements yet',

    // packages
    'الباقات والأسعار': 'Packages & prices', 'باقة': 'Package',
    'لا توجد باقات': 'No packages yet', 'تعديل باقة': 'Edit package', 'باقة جديدة': 'New package',
    'اسم الباقة': 'Package name', 'عدد المقاعد': 'Seats per package', 'إضافة الباقة': 'Add package',
    'حذف الباقة؟': 'Delete this package?', 'أفلام مرتبطة': 'Linked movies',

    // users
    'المستخدمون': 'Users', 'الحسابات': 'Accounts', 'أنت': 'You', 'حذف الحساب؟': 'Delete this account?',
    'إضافة مستخدم': 'Add user', 'إنشاء الحساب': 'Create account', 'تعديل مستخدم': 'Edit user',
    'كلمة مرور جديدة (اتركها فارغة للإبقاء)': 'New password (leave blank to keep)',

    // announcements
    'الإعلانات': 'Announcements', 'كل الإعلانات': 'All announcements', 'النشر': 'Publish',
    'مسودة': 'Draft', 'حذف الإعلان؟': 'Delete this announcement?', 'لا توجد إعلانات': 'No announcements yet',
    'تعديل إعلان': 'Edit announcement', 'إعلان جديد': 'New announcement',
    'البطولة (اختياري)': 'Tournament (optional)', 'النص': 'Body', 'بطولة الأسبوع': 'Tournament of the week',
    'نشر الإعلان': 'Publish announcement',

    // treasury
    'الخزينة الرئيسية': 'Main treasury', 'الرصيد الحالي': 'Current balance',
    'يشمل رصيد الافتتاح': 'includes the opening balance', 'تحصيلات اليوم': 'Collections today',
    'مصروفات وسحوبات': 'Expenses & withdrawals', 'صافي الفترة': 'Net for period',
    'دفتر الحركات': 'Movements ledger', 'كل البنود': 'All categories', 'تطبيق': 'Apply',
    'لا توجد حركات في هذه الفترة': 'No movements in this period',
    'تسجيل مصروف / سحب': 'Record expense / withdrawal', 'مصروف تشغيلي': 'Operating expense',
    'سحب / توريد للبنك': 'Bank deposit', 'تسوية': 'Adjustment', 'خصم من الخزينة': 'Deduct from treasury',
    'الإيرادات حسب البند': 'Revenue by category', 'لا إيرادات في الفترة المحددة': 'No revenue in this period',
    'الانتقال إلى الإغلاق اليومي': 'Go to daily closing', 'الإغلاق اليومي للخزينة': 'Daily treasury closing',
    'رصيد الافتتاح': 'Opening balance', 'إجمالي الداخل': 'Total in', 'إجمالي الخارج': 'Total out',
    'عدد الحركات': 'Movements', 'إغلاق اليوم واعتماده': 'Close and approve the day',
    'حركات اليوم': 'Today’s movements', 'لا حركات في هذا اليوم': 'No movements on this day',
    'سجل الإغلاقات السابقة': 'Closing history', 'الافتتاح': 'Opening', 'الرصيد': 'Balance',
    'النقد المعدود': 'Cash counted', 'الفرق': 'Difference', 'لم يتم إغلاق أي يوم بعد': 'No day closed yet',

    // tournaments
    'البطولات': 'Tournaments', 'كل البطولات': 'All tournaments', 'البداية': 'Starts',
    'حذف البطولة وكل بياناتها؟': 'Delete this tournament and all its data?',
    'لا توجد بطولات': 'No tournaments yet', 'بيانات البطولة': 'Tournament details',
    'تاريخ البداية': 'Start date', 'وقت البداية': 'Start time', 'رسم الاشتراك': 'Entry fee',
    'الجائزة': 'Prize', 'المشاركون': 'Participants', 'المباريات': 'Matches', 'الشكل': 'Format',
    'بطولة جديدة': 'New tournament', 'إجراء القرعة': 'Run the draw',

    // movies / showtimes / videos
    'كل الأفلام': 'All movies', 'فيلم جديد': 'New movie', 'أوقات اللعب': 'Play times',
    'كل الألعاب': 'All games', 'لعبة جديدة': 'New game', 'لا توجد فيديوهات': 'No videos yet',
    'مكتبة الفيديو': 'Video library', 'التصنيفات': 'Genres', 'الأفلام': 'Movies',
    'الألعاب': 'Games', 'دليل التشغيل': 'Operations guide',

    // scan
    'نتيجة الفحص': 'Result', 'تأكيد الدفع': 'Confirm payment', 'تسجيل الحضور': 'Check in',
    'رقم الحجز أو محتوى رمز QR': 'Booking reference or QR payload',
    'بحث وعرض حالة الحجز': 'Look up booking', 'الماسح الضوئي': 'Scanner',
    'تشغيل الكاميرا': 'Start camera', 'إيقاف': 'Stop',
    'لم يتم فحص أي رمز بعد': 'Nothing scanned yet', 'لم يُعثر على الحجز': 'Booking not found',
    'سجل الدفعات': 'Payment history', 'نقدًا': 'Cash', 'بطاقة': 'Card', 'تأكيد': 'Confirm',
    'استرجاع': 'Refund', 'طباعة': 'Print',

    // bookings hub
    'تذاكر السينما': 'Movie tickets', 'حجوزات الألعاب': 'Game bookings',
    'حجوزات النادي': 'Club bookings', 'حجوزات المقهى': 'Café bookings', 'تفاصيل': 'Details',
    'بيانات العميل': 'Customer', 'المناسبة': 'Occasion', 'النشاط': 'Activity'
  };

  var SKIP = { SCRIPT: 1, STYLE: 1, CODE: 1, PRE: 1, TEXTAREA: 1 };
  var ATTRS = ['placeholder', 'title', 'aria-label'];

  function translate(el) {
    if (SKIP[el.tagName]) return;
    if (el.closest && el.closest('[data-no-i18n]')) return;

    for (var i = 0; i < ATTRS.length; i++) {
      var a = ATTRS[i], v = el.getAttribute && el.getAttribute(a);
      if (v && DICT[v.trim()]) el.setAttribute(a, DICT[v.trim()]);
    }

    if (el.children.length === 0) {
      var raw = el.textContent;
      var key = raw.trim();
      if (key && DICT[key]) {
        var lead = raw.match(/^\s*/)[0], trail = raw.match(/\s*$/)[0];
        el.textContent = lead + DICT[key] + trail;
      }
    }
  }

  function walk(root) {
    if (root.nodeType === 1) translate(root);
    var nodes = root.querySelectorAll ? root.querySelectorAll('*') : [];
    for (var i = 0; i < nodes.length; i++) translate(nodes[i]);
  }

  function start() {
    if ((document.documentElement.lang || 'ar') !== 'en') return;
    walk(document.body);
    if (window.MutationObserver) {
      new MutationObserver(function (muts) {
        for (var i = 0; i < muts.length; i++) {
          var added = muts[i].addedNodes;
          for (var j = 0; j < added.length; j++) {
            if (added[j].nodeType === 1) walk(added[j]);
          }
        }
      }).observe(document.body, { childList: true, subtree: true });
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})();
