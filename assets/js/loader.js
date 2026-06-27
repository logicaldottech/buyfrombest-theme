/* Reviews Hub - page transition loader + image skeletons */
(function(){
  "use strict";

  /* ---- Top progress bar on navigation ---- */
  var bar = document.createElement('div');
  bar.id = 'rh-progress';
  document.addEventListener('DOMContentLoaded', function(){
    document.body.appendChild(bar);
  });

  function startBar(){
    bar.style.transition = 'none';
    bar.style.width = '0';
    bar.style.opacity = '1';
    // force reflow
    void bar.offsetWidth;
    bar.style.transition = 'width 0.4s ease, opacity 0.3s ease';
    bar.style.width = '75%';
  }
  function finishBar(){
    bar.style.width = '100%';
    setTimeout(function(){ bar.style.opacity = '0'; bar.style.width = '0'; }, 250);
  }

  // trigger on internal link clicks (same-site navigation)
  document.addEventListener('click', function(e){
    var a = e.target.closest && e.target.closest('a');
    if(!a) return;
    var href = a.getAttribute('href') || '';
    if(a.target === '_blank' || a.hasAttribute('download')) return;
    if(href.indexOf('#') === 0 || href === '' || href.charAt(0) === '#') return;
    if(href.indexOf('mailto:')===0 || href.indexOf('tel:')===0) return;
    // only same-origin
    if(a.hostname && a.hostname !== window.location.hostname) return;
    startBar();
  });
  // safety: finish if user comes back
  window.addEventListener('pageshow', finishBar);
  window.addEventListener('beforeunload', startBar);

  /* ---- Image skeleton: fade in images, show shimmer until loaded ---- */
  function setupImages(){
    var imgs = document.querySelectorAll('.rh-featured img, .rh-fp-post-thumb img, .rh-arch-thumb img, .rh-side-thumb img, .rh-card-logo');
    imgs.forEach(function(img){
      if(img.tagName !== 'IMG') return;
      var wrap = img.parentNode;
      if(img.complete && img.naturalWidth > 0){
        img.classList.add('rh-img-loaded');
      } else {
        if(wrap && wrap.classList) wrap.classList.add('rh-img-loading');
        img.addEventListener('load', function(){
          img.classList.add('rh-img-loaded');
          if(wrap && wrap.classList) wrap.classList.remove('rh-img-loading');
        });
        img.addEventListener('error', function(){
          if(wrap && wrap.classList) wrap.classList.remove('rh-img-loading');
        });
      }
    });
  }
  document.addEventListener('DOMContentLoaded', setupImages);
})();
