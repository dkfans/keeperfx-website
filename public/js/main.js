
function handleSpoilers()
{
    $.each($('.spoiler'), function(i, el){
        let $el = $(el);

        // Reset if it is already initialized
        $el.off('click');

        // Remove fallback spoiler CSS
        $el.removeClass('spoiler-hover');
        $el.addClass('spoiler-clickable');

        // Handle click
        $el.on('click', function(e){

            $(this).css('transition', '0.3s');
            $(this).removeClass('spoiler-clickable');

            // We remove the spoiler class
            // This makes the element impossible to be re-initialized
            // If we ever do want to reinitialize them, the logic needs to be changed
            $(this).removeClass('spoiler');
        });
    });
}

function setImageLoadingHandler(element, fallbackImage, showSpinner = true)
{
    const $img = $(element);

    // Skip <picture>, and only skip <a> if it's purely inline (no block/flex box of its own)
    let $container = $img.parent();
    if ($container.is('picture')) {
        $container = $container.parent();
    }
    if ($container.is('a') && $container.css('display') === 'inline') {
        $container = $container.parent();
    }

    const addedRelative = $container.css('position') === 'static';

    function cleanup() {
        $container.find('.spinner').remove();
        if (addedRelative) {
            $container.removeClass('position-relative');
        }
        $img.fadeTo(400, 1);
    }

    function fixBrokenImage() {
        if ($img.attr('src') !== fallbackImage) {
            $img.attr('src', fallbackImage);
        } else {
            cleanup();
        }
    }

    if ($img[0].complete) {
        if ($img[0].naturalWidth === 0) {
            fixBrokenImage();
        }
        return;
    }

    $img.on('error', fixBrokenImage);
    $img.on('load', cleanup);

    if (showSpinner) {
        if (addedRelative) {
            $container.addClass('position-relative');
        }
        $container.prepend('<div class="spinner position-absolute top-50 start-50 translate-middle"><div class="spinner-border" style="border-width: 0.186rem;" role="status"><span class="visually-hidden">Loading...</span></div></div>');
        $img.fadeTo(0, 0);
    }
}

function refreshCsrf(callback) {
    $.ajax({
        url: "/account/csrf",
        method: 'GET',

        dataType: 'json', // return type data,
        success: function(data) {

            if(typeof data.success === 'undefined'){
                toastr.error('Something went wrong.');
                return false;
            }

            if(!data.success){
                toastr.error('Failed to refresh CSRF token.');
                return false;
            }

            if(typeof data.csrf === 'undefined'){
                toastr.error('Something went wrong.');
                return false;
            }

            $('input[name="csrf_name"]').val(data.csrf.name);
            $('input[name="csrf_value"]').val(data.csrf.value);

            app_store.csrf = data.csrf;

            if(typeof callback != 'undefined') {
                callback();
            }
        },
        error: function(jqXHR, textStatus, errorThrown) {
            toastr.error('Failed to refresh CSRF token.');
        }
    });
}

function isValidIPv4(ip) {
    return /^((25[0-5]|2[0-4][0-9]|1[0-9]{2}|[1-9]?[0-9])\.){3}(25[0-5]|2[0-4][0-9]|1[0-9]{2}|[1-9]?[0-9])$/.test(ip);
}

function isValidIPv6(ip) {
    return /^(([0-9a-fA-F]{1,4}:){7}[0-9a-fA-F]{1,4}|::|(([0-9a-fA-F]{1,4}:){1,7}:)|(([0-9a-fA-F]{1,4}:){1,6}:[0-9a-fA-F]{1,4})|(([0-9a-fA-F]{1,4}:){1,5}(:[0-9a-fA-F]{1,4}){1,2})|(([0-9a-fA-F]{1,4}:){1,4}(:[0-9a-fA-F]{1,4}){1,3})|(([0-9a-fA-F]{1,4}:){1,3}(:[0-9a-fA-F]{1,4}){1,4})|(([0-9a-fA-F]{1,4}:){1,2}(:[0-9a-fA-F]{1,4}){1,5})|([0-9a-fA-F]{1,4}:)((:[0-9a-fA-F]{1,4}){1,6}))$/.test(ip);
}

function isValidIP(ip) {
    return isValidIPv4(ip) || isValidIPv6(ip);
}

// Document ready
$(function(){

    // Load popovers
    $.each($('[data-bs-toggle="popover"]'), function(i, element){
        new bootstrap.Popover(element, {trigger: 'hover'})
    });

    // Show outgoing icon on URLs on hover
    $('a.outgoing-hover-icon ion-icon').hide();
    $('a.outgoing-hover-icon').on('mouseenter', function(e){
        $(this).find('ion-icon').show();
    }).on('mouseleave', function(e){
        $(this).find('ion-icon').hide();
    })

    // Load dynamic timestamps
    jQuery.timeago.settings.allowFuture = true;
    $("time").timeago();
    $("time").attr("title", null);

    // Handle failed/invalid json responses for Ajax calls
    $(document).ajaxError(function (event, xhr, settings){

        // Only handle json data types
        if(settings.dataType !== 'json'){
            return false;
        }

        // Unauthorized check
        if(xhr.status === 401){
            toastr.warning('You need to be logged in to do this.');
            return false;
        }

        // Website unavailable
        if(xhr.status === 503){
            toastr.warning('The website is currently unavailable.');
            return false;
        }

        toastr.error('Something went wrong.');
    });

    // Show button loader on form submits
    $("form").on('submit', function(event){
        $(this).find('.btn[type=submit]').buttonLoader(true);
    });

    // Send email verifications
    if(app_store.send_email != -1){

        $.ajax({
            type: 'GET',
            url: '/email/send/' + app_store.send_email,
            dataType: 'json'
        });
    }

    // Handle spoilers
    handleSpoilers();

    // Check for a possible slow CloudFlare endpoint on download (workshop and alphas).
    // Some providers don't work nicely with CloudFlare so this check will see what
    // country we are from, and what CloudFlare endpoint we're connected to.
    // If this is a known combo that produces slow downloads we'll alert the user.
    if(app_store.cf_slow_endpoint_check)
    {
        $('a[href^="/workshop/download/"], a[href^="/download/"]').on('click', function(e){

            // Try and get the CloudFlare CDN trace
            $.ajax({
                type: 'GET',
                url: '/cdn-cgi/trace',
                success: function(data){

                    let knowIssues = false;

                    // Grab `colo` and `loc`
                    let colo = data.match(/colo=(\w+)/)[1];
                    let loc = data.match(/loc=(\w+)/)[1];
                    if(typeof colo == 'undefined' || typeof loc == 'undefined'){
                        return;
                    }

                    // Check for Germany connecting to an endpoint in the US
                    if(colo == "EWR" && loc == "DE"){
                        knowIssues = true;
                    }

                    // If there are known issues we'll show a notice
                    if(knowIssues){
                        toastr.info('You might be experiencing slow download speeds. Please try again later if you have any issues.');
                    }
                }
            });
        });
    }

    // Check if URL has #nav-top and scroll instantly to it using an offset
    if (window.location.hash === '#nav-top') {

        // Scroll
        const $navTop = $('#nav-top');
        if ($navTop.length) {
            window.scrollTo({top:$navTop[0].offsetTop - 15, behavior: 'auto'});
        }

        // Remove hashbang including "#"
        history.replaceState(null, null, window.location.pathname + window.location.search);
    }

    // Fix broken avatars
    $('img.user-avatar, .account-settings-avatar img').each(function() {
        setImageLoadingHandler(this, "/img/horny-face-256.png", false);
    });

    // Youtube Widget
    $('.youtube-wrapper').each(function () {
        const $wrapper = $(this);
        const videoId = $wrapper.data('video-id');

        const $button = $('<div>', {
            class: 'youtube-play-button'
        });

        $wrapper.append($button);

        $wrapper.on('click', function () {

            if ($wrapper.hasClass('is-playing')) {
                return;
            }

            $wrapper.addClass('is-playing');

            const iframe = $('<iframe>', {
                src: 'https://www.youtube-nocookie.com/embed/' + videoId + '?autoplay=1',
                title: 'YouTube video player',
                frameborder: 0,
                allow: 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share',
                referrerpolicy: 'strict-origin-when-cross-origin',
                allowfullscreen: true,
                width: '100%',
                height: '100%'
            });

            $wrapper.empty().append(iframe);
        });
    });

    // Scroll up button visibility
    $(window).scroll(function() {
        if ($(this).scrollTop() > 100) {
            if ($('#scroll-up-button').is(':visible') == false){
                $('#scroll-up-button').fadeIn();
            }
        } else {
            if ($('#scroll-up-button').is(':visible')) {
                $('#scroll-up-button').fadeOut();
            }
        }
    });

    // Scroll up button handler
    $('#scroll-up-button').click(function() {
        $('#scroll-up-button').fadeOut();
        $('html, body').animate({ scrollTop: 0 }, 250);
    });

    // Handle clear input fields
    $('[data-input-clear-button]').clearInputButton();
});

