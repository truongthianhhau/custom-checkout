jQuery(function ($) {
    'use strict';

    if (typeof ccReviewsParams === 'undefined') {
        return;
    }

    var maxImg = parseInt(ccReviewsParams.number_img_upload, 10) || 3;
    var maxSize = parseInt(ccReviewsParams.img_size, 10) || 512000;
    var minLen = parseInt(ccReviewsParams.minlength, 10) || 10;

    function updateCharCount() {
        var len = ($('#comment').val() || '').replace(/\s/g, '').length;
        $('#countContent').text(len + ' ' + ccReviewsParams.i18n.min_chars);
    }

    $(document).on('input', '#comment', updateCharCount);

    function initReviewFormStars() {
        var $form = $('#review_form');
        if (!$form.length) {
            return;
        }
        $form.find('p.stars').remove();
        $form.find('select#rating').not('[type="hidden"]').remove();

        var $stars = $form.find('.cc-review-form-stars');
        var $input = $form.find('input#rating[type="hidden"]');
        var $hint = $form.find('.cc-review-form-stars-hint');
        if (!$stars.length || !$input.length) {
            return;
        }

        function paint(val) {
            $stars.find('.cc-form-star').each(function () {
                var v = parseInt($(this).data('value'), 10);
                $(this).toggleClass('is-on', v <= val);
            });
        }

        $stars.find('.cc-form-star').off('click.ccstars').on('click.ccstars', function () {
            var val = parseInt($(this).data('value'), 10);
            $input.val(val);
            paint(val);
            $hint.text($(this).data('label') || '');
        });

        $stars.find('.cc-form-star').off('mouseenter.ccstars mouseleave.ccstars')
            .on('mouseenter.ccstars', function () {
                paint(parseInt($(this).data('value'), 10));
            })
            .on('mouseleave.ccstars', function () {
                var current = parseInt($input.val(), 10) || 0;
                paint(current);
            });
    }

    if ($.fn.magnificPopup && $('#review_form_wrapper').length) {
        $('.btn-reviews-now').on('click', function (e) {
            e.preventDefault();
            $.magnificPopup.open({
                items: { src: '#review_form_wrapper', type: 'inline' },
                mainClass: 'devvn-reviews-popup',
                closeOnBgClick: true,
                callbacks: {
                    open: function () {
                        initReviewFormStars();
                    }
                }
            });
        });
    }

    initReviewFormStars();
    setTimeout(initReviewFormStars, 400);

    var $listAttach = $('.list_attach');
    var $attachView = $('.devvn_attach_view');

    function refreshAttachBtn() {
        var count = $('li', $attachView).not('.li_file_hide').length;
        if (count >= maxImg) {
            $listAttach.removeClass('show-btn');
        } else {
            $listAttach.addClass('show-btn');
        }
    }

    $(document).on('click', '.devvn_insert_attach', function () {
        if ($('li', $attachView).not('.li_file_hide').length >= maxImg) {
            return;
        }
        var uid = 'cc_file_' + Date.now();
        var $li = $('<li class="li_file_hide"><input type="file" name="attach[]" id="' + uid + '" accept="image/jpeg,image/png,image/gif"></li>');
        $attachView.append($li);
        $('#' + uid).trigger('click');
    });

    $(document).on('change', 'input[name="attach[]"]', function (e) {
        var file = e.target.files[0];
        if (!file) {
            return;
        }
        if (file.size > maxSize) {
            alert(ccReviewsParams.i18n.file_size);
            $(this).closest('li').remove();
            return;
        }
        var reader = new FileReader();
        var $input = $(this);
        reader.onload = function (ev) {
            var $wrap = $('<li><div class="img-wrap"><span class="close">&times;</span><div class="img-wrap-box"><img src="" alt=""></div></div></li>');
            $wrap.find('img').attr('src', ev.target.result);
            $input.closest('li').replaceWith($wrap);
            refreshAttachBtn();
        };
        reader.readAsDataURL(file);
    });

    $(document).on('click', '.devvn_attach_view .close', function () {
        $(this).closest('li').remove();
        refreshAttachBtn();
    });

    $('#devvn_cmt').on('submit', function (e) {
        e.preventDefault();
        var $form = $(this);
        var content = $('#devvn_cmt_content').val() || '';
        if (content.trim().length < 20) {
            alert('Bình luận tối thiểu 20 ký tự.');
            return;
        }
        $.post(ccReviewsParams.ajax_url, {
            action: 'cc_cmt_submit',
            content: content,
            cmt_data: $form.serialize()
        }).done(function (res) {
            if (res && res.success && res.data && res.data.fragments) {
                $.each(res.data.fragments, function (sel, html) {
                    $(sel).html(html);
                });
                $('#devvn_cmt_content').val('');
            } else {
                alert((res && res.data) ? res.data : 'Gửi thất bại');
            }
        });
    });

    if ($('.cmt_attachment_img a').length && $.fn.magnificPopup) {
        $('.cmt_attachment_img').magnificPopup({
            delegate: 'a',
            type: 'image',
            gallery: { enabled: true }
        });
    }

    refreshAttachBtn();
    updateCharCount();

    var $reviewForm = $('#commentform');
    if ($reviewForm.length) {
        $reviewForm.attr('enctype', 'multipart/form-data');
    }

    function applyReviewFilter($activeBtn) {
        var $wrap = $('.cc-reviews-filter-wrap');
        var $list = $('.cc-review-list > li');
        var $empty = $wrap.find('.cc-reviews-filter-empty');
        if (!$wrap.length || !$list.length || !$activeBtn.length) {
            return;
        }

        var filter = $activeBtn.data('filter');
        var star = parseInt($activeBtn.data('star'), 10);
        var visible = 0;

        $list.each(function () {
            var $li = $(this);
            var show = true;
            var r = parseInt($li.attr('data-cc-rating'), 10) || 0;
            var hasText = $li.attr('data-cc-has-text') === '1';
            var hasMedia = $li.attr('data-cc-has-media') === '1';

            if (filter === 'star' && star) {
                show = r === star;
            } else if (filter === 'text') {
                show = hasText;
            } else if (filter === 'media') {
                show = hasMedia;
            }

            $li.toggle(show);
            if (show) {
                visible++;
            }
        });

        $empty.prop('hidden', visible > 0);
    }

    $(document).on('click', '.cc-review-filter', function () {
        var $btn = $(this);
        $('.cc-review-filter').removeClass('is-active');
        $btn.addClass('is-active');
        applyReviewFilter($btn);
    });

    $(document).on('click', '.cc-layout-btn', function () {
        var $btn = $(this);
        var layout = $btn.data('layout');
        var $switcher = $btn.closest('.cc-layout-switcher');
        var target = $switcher.data('cc-layout-target');
        var cols = $switcher.data('cc-cols') || '2';

        $switcher.find('.cc-layout-btn').removeClass('is-active');
        $btn.addClass('is-active');

        var $targetEl = target === 'discussion'
            ? $('.devvn_cmt_list_box.cc-comment-layout')
            : $('ol.cc-review-list.cc-comment-layout');

        if (!$targetEl.length) {
            return;
        }

        $targetEl.removeClass('cc-layout-list cc-layout-grid cc-layout-masonry')
            .addClass('cc-layout-' + layout)
            .css('--cc-layout-cols', cols);
    });
});
