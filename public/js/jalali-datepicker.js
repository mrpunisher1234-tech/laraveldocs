/* تقویم شمسی (جلالی) برای فرم نسخه‌ها — بدون وابستگی بیرونی */

(function initJalaliDatePicker() {
    'use strict';

    var wrap = document.getElementById('jalaliPickerWrap');
    var hiddenInput = document.getElementById('released_at');
    var displayInput = document.getElementById('released_at_jalali');
    var toggleBtn = document.getElementById('jalaliPickerToggle');
    var popover = document.getElementById('jalaliPopover');
    var form = document.getElementById('changelogForm');

    if (!wrap || !hiddenInput || !displayInput || !popover) return;

    var months = [
        'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
        'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'
    ];
    var weekdays = ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'];
    var faDigits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

    function toFa(val) {
        return String(val).replace(/\d/g, function (d) { return faDigits[d]; });
    }

    function pad2(n) {
        return n < 10 ? '0' + n : String(n);
    }

    function isJalaliLeap(jy) {
        var r = ((jy % 33) + 33) % 33;
        return [1, 5, 9, 13, 17, 22, 26, 30].indexOf(r) !== -1;
    }

    function monthLengths(jy) {
        return [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, isJalaliLeap(jy) ? 30 : 29];
    }

    function nowruzJdn(jy) {
        var jdn = 2460390; // ۱ فروردین ۱۴۰۳
        if (jy > 1403) {
            for (var y = 1403; y < jy; y++) jdn += isJalaliLeap(y) ? 366 : 365;
        } else if (jy < 1403) {
            for (var y2 = 1403; y2 > jy; y2--) jdn -= isJalaliLeap(y2 - 1) ? 366 : 365;
        }
        return jdn;
    }

    function gregorianToJdn(gy, gm, gd) {
        var a = Math.floor((14 - gm) / 12);
        var y = gy + 4800 - a;
        var m = gm + 12 * a - 3;
        return gd
            + Math.floor((153 * m + 2) / 5)
            + 365 * y
            + Math.floor(y / 4)
            - Math.floor(y / 100)
            + Math.floor(y / 400)
            - 32045;
    }

    function jdnToGregorian(jdn) {
        var l = jdn + 68569;
        var n = Math.floor((4 * l) / 146097);
        l = l - Math.floor((146097 * n + 3) / 4);
        var i = Math.floor((4000 * (l + 1)) / 1461001);
        l = l - Math.floor((1461 * i) / 4) + 31;
        var j = Math.floor((80 * l) / 2447);
        var d = l - Math.floor((2447 * j) / 80);
        l = Math.floor(j / 11);
        var m = j + 2 - 12 * l;
        var y = 100 * (n - 49) + i + l;
        return { year: y, month: m, day: d };
    }

    function jdnToJalali(jdn) {
        var jy = 1403;
        while (jdn < nowruzJdn(jy)) jy--;
        while (jdn >= nowruzJdn(jy + 1)) jy++;
        var dayOfYear = jdn - nowruzJdn(jy) + 1;
        var lengths = monthLengths(jy);
        var jm = 1;
        for (var idx = 0; idx < lengths.length; idx++) {
            if (dayOfYear <= lengths[idx]) {
                jm = idx + 1;
                break;
            }
            dayOfYear -= lengths[idx];
        }
        return { year: jy, month: jm, day: dayOfYear };
    }

    function jalaliToJdn(jy, jm, jd) {
        var jdn = nowruzJdn(jy);
        var lengths = monthLengths(jy);
        for (var idx = 0; idx < jm - 1; idx++) {
            jdn += lengths[idx];
        }
        return jdn + (jd - 1);
    }

    function parseGregorian(str) {
        var match = /^(\d{4})-(\d{2})-(\d{2})$/.exec((str || '').trim());
        if (!match) return null;
        return jdnToJalali(gregorianToJdn(+match[1], +match[2], +match[3]));
    }

    var now = new Date();
    var todayJ = jdnToJalali(gregorianToJdn(now.getFullYear(), now.getMonth() + 1, now.getDate()));
    var selected = parseGregorian(hiddenInput.value);
    var viewYear = selected ? selected.year : todayJ.year;
    var viewMonth = selected ? selected.month : todayJ.month;

    function syncDisplay() {
        if (selected) {
            displayInput.value = toFa(selected.year + '/' + pad2(selected.month) + '/' + pad2(selected.day));
            var g = jdnToGregorian(jalaliToJdn(selected.year, selected.month, selected.day));
            hiddenInput.value = g.year + '-' + pad2(g.month) + '-' + pad2(g.day);
        } else {
            displayInput.value = '';
        }
    }

    function selectDate(jy, jm, jd) {
        selected = { year: jy, month: jm, day: jd };
        viewYear = jy;
        viewMonth = jm;
        syncDisplay();
        close();
    }

    function render() {
        popover.innerHTML = '';

        var head = document.createElement('div');
        head.className = 'jalali-head';

        var prevBtn = document.createElement('button');
        prevBtn.type = 'button';
        prevBtn.className = 'jalali-nav-btn';
        prevBtn.setAttribute('aria-label', 'ماه قبل');
        prevBtn.textContent = '‹';
        prevBtn.addEventListener('click', function () {
            viewMonth--;
            if (viewMonth < 1) { viewMonth = 12; viewYear--; }
            render();
        });

        var selectors = document.createElement('div');
        selectors.className = 'jalali-selectors';

        var monthSel = document.createElement('select');
        monthSel.setAttribute('aria-label', 'ماه');
        months.forEach(function (name, index) {
            var opt = document.createElement('option');
            opt.value = index + 1;
            opt.textContent = name;
            if (index + 1 === viewMonth) opt.selected = true;
            monthSel.appendChild(opt);
        });
        monthSel.addEventListener('change', function () {
            viewMonth = parseInt(monthSel.value, 10);
            render();
        });

        var yearSel = document.createElement('select');
        yearSel.setAttribute('aria-label', 'سال');
        for (var y = todayJ.year - 10; y <= todayJ.year + 5; y++) {
            var yOpt = document.createElement('option');
            yOpt.value = y;
            yOpt.textContent = toFa(y);
            if (y === viewYear) yOpt.selected = true;
            yearSel.appendChild(yOpt);
        }
        yearSel.addEventListener('change', function () {
            viewYear = parseInt(yearSel.value, 10);
            render();
        });

        selectors.appendChild(monthSel);
        selectors.appendChild(yearSel);

        var nextBtn = document.createElement('button');
        nextBtn.type = 'button';
        nextBtn.className = 'jalali-nav-btn';
        nextBtn.setAttribute('aria-label', 'ماه بعد');
        nextBtn.textContent = '›';
        nextBtn.addEventListener('click', function () {
            viewMonth++;
            if (viewMonth > 12) { viewMonth = 1; viewYear++; }
            render();
        });

        head.appendChild(prevBtn);
        head.appendChild(selectors);
        head.appendChild(nextBtn);
        popover.appendChild(head);

        var weekRow = document.createElement('div');
        weekRow.className = 'jalali-weekdays';
        weekdays.forEach(function (w) {
            var span = document.createElement('span');
            span.textContent = w;
            weekRow.appendChild(span);
        });
        popover.appendChild(weekRow);

        var daysGrid = document.createElement('div');
        daysGrid.className = 'jalali-days';

        var firstJdn = jalaliToJdn(viewYear, viewMonth, 1);
        var startOffset = (firstJdn + 2) % 7; // شنبه = 0
        for (var blank = 0; blank < startOffset; blank++) {
            var empty = document.createElement('span');
            daysGrid.appendChild(empty);
        }

        var totalDays = monthLengths(viewYear)[viewMonth - 1];
        for (var d = 1; d <= totalDays; d++) {
            (function (dayNum) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'jalali-day';
                btn.textContent = toFa(dayNum);

                if (viewYear === todayJ.year && viewMonth === todayJ.month && dayNum === todayJ.day) {
                    btn.classList.add('is-today');
                }
                if (selected && viewYear === selected.year && viewMonth === selected.month && dayNum === selected.day) {
                    btn.classList.add('is-selected');
                }

                btn.addEventListener('click', function () {
                    selectDate(viewYear, viewMonth, dayNum);
                });
                daysGrid.appendChild(btn);
            })(d);
        }
        popover.appendChild(daysGrid);

        var foot = document.createElement('div');
        foot.className = 'jalali-foot';

        var todayBtn = document.createElement('button');
        todayBtn.type = 'button';
        todayBtn.className = 'jalali-foot-btn';
        todayBtn.textContent = 'امروز';
        todayBtn.addEventListener('click', function () {
            selectDate(todayJ.year, todayJ.month, todayJ.day);
        });

        var closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'jalali-foot-btn is-close';
        closeBtn.textContent = 'بستن';
        closeBtn.addEventListener('click', close);

        foot.appendChild(todayBtn);
        foot.appendChild(closeBtn);
        popover.appendChild(foot);
    }

    function open() {
        render();
        popover.hidden = false;
    }

    function close() {
        popover.hidden = true;
    }

    function toggle() {
        if (popover.hidden) open(); else close();
    }

    displayInput.addEventListener('click', toggle);
    if (toggleBtn) toggleBtn.addEventListener('click', toggle);

    document.addEventListener('click', function (event) {
        if (!popover.hidden && !wrap.contains(event.target)) {
            close();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !popover.hidden) {
            close();
        }
    });

    if (form) {
        form.addEventListener('submit', function (event) {
            // فقط وقتی فیلد تاریخ اجباری است، جلوی ارسال بدون تاریخ را بگیر.
            if (displayInput.hasAttribute('required') && !hiddenInput.value) {
                event.preventDefault();
                open();
                displayInput.focus();
            }
        });
    }

    syncDisplay();
})();
