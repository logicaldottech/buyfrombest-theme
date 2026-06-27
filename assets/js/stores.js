/* Reviews Hub - Store Finder client logic */
(function(){
  "use strict";
  var ALL = [], VIEW = [], COMPARE = [], userLoc = null, map = null, markers = [];
  var $ = function(id){ return document.getElementById(id); };

  var state = { q:"", type:"all", cat:"", minRating:0, price:"", verified:false, sort:"rating" };

  function decode(s){ var t=document.createElement('textarea'); t.innerHTML=s||''; return t.value; }

  function haversine(a,b,c,d){
    function r(x){return x*Math.PI/180;}
    var R=3959, dLat=r(c-a), dLon=r(d-b);
    var x=Math.sin(dLat/2)*Math.sin(dLat/2)+Math.cos(r(a))*Math.cos(r(c))*Math.sin(dLon/2)*Math.sin(dLon/2);
    return R*2*Math.atan2(Math.sqrt(x),Math.sqrt(1-x));
  }

  function fetchStores(){
    fetch(window.RH_STORES_API).then(function(r){return r.json();}).then(function(data){
      ALL = data.map(function(s){ s.name=decode(s.name); s.categories=(s.categories||[]).map(decode); return s; });
      apply();
    }).catch(function(){ $('rhResults').innerHTML='<p>Could not load stores. Please refresh.</p>'; });
  }

  function priceRank(p){ return (p||'').length || 99; }

  function apply(){
    VIEW = ALL.filter(function(s){
      if(state.q){
        var hay=(s.name+' '+(s.categories||[]).join(' ')+' '+(s.bestfor||'')+' '+(s.excerpt||'')).toLowerCase();
        if(hay.indexOf(state.q.toLowerCase())<0) return false;
      }
      if(state.cat && (s.catslugs||[]).indexOf(state.cat)<0) return false;
      if(state.minRating && s.rating < state.minRating) return false;
      if(state.price && s.price !== state.price) return false;
      if(state.verified && !s.verified) return false;
      return true;
    });

    var tierw={featured:3,priority:2,basic:1};
    function spw(s){ return s.sponsored ? (tierw[s.sponsor_tier]||1) : 0; }
    VIEW.sort(function(a,b){
      // sponsored always floats to the top regardless of sort
      var d=spw(b)-spw(a); if(d!==0) return d;
      switch(state.sort){
        case 'name': return a.name.localeCompare(b.name);
        case 'price-low': return priceRank(a.price)-priceRank(b.price);
        default: return (b.rating||0)-(a.rating||0);
      }
    });

    render();
  }

  function stars(n){ n=Math.round(n); return '<span class="rh-card-stars">'+'★'.repeat(n)+'☆'.repeat(5-n)+'</span>'; }

  function scoreClass(r){ if(r>=9)return'is-top'; if(r>=8)return'is-good'; return''; }

  function renderActiveFilters(){
    var box=$('rhActiveFilters'); if(!box) return;
    var chips=[];
    if(state.cat) chips.push(['cat', $('rhFiltCat').options[$('rhFiltCat').selectedIndex].text]);
    if(state.minRating>0) chips.push(['rating', state.minRating+'+ rating']);
    if(state.price) chips.push(['price', state.price]);
    if(state.verified) chips.push(['verified','Verified only']);
    box.innerHTML = chips.map(function(c){
      return '<span class="rh-afilter" data-f="'+c[0]+'">'+c[1]+' <button data-clear="'+c[0]+'">&times;</button></span>';
    }).join('');
  }

  function render(){
    var box=$('rhResults');
    var n=VIEW.length;
    $('rhCount').innerHTML = n ? '<strong>'+n+'</strong> store'+(n!==1?'s':'')+' found' : 'No stores found';
    renderActiveFilters();
    if(!n){
      box.innerHTML='<div class="rh-noresult"><p>No stores match your filters.</p><button class="rh-filt-reset" onclick="document.getElementById(\'rhReset\').click()">Reset filters</button></div>';
      return;
    }
    box.innerHTML = VIEW.map(function(s){
      var cmp = COMPARE.indexOf(s.id)>=0;
      var dist = '';
      var badges='';
      if(s.sponsored) badges+='<span class="rh-badge-sponsored">Sponsored</span>';
      if(!s.sponsored && s.rating>=9.3) badges+='<span class="rh-badge-top">Top rated</span>';
      var st=s.stars||Math.round((s.rating||0)/2);
      var ratingPct = Math.min(100,(s.rating||0)*10);
      return '<div class="rh-store-card'+(s.sponsored?' is-sponsored':'')+'">'+
        (badges?'<div class="rh-card-badges">'+badges+'</div>':'')+
        '<div class="rh-card-top">'+
          (s.logo?'<img class="rh-card-logo" src="'+s.logo+'" alt="'+s.name+' logo" width="44" height="44" loading="lazy">':'<span class="rh-card-logo rh-card-logo-ph">'+(s.name?s.name.charAt(0):'?')+'</span>')+
          '<div class="rh-card-h"><a href="'+s.permalink+'" class="rh-card-name">'+s.name+'</a>'+
          '<span class="rh-card-sub">'+stars(st)+(s.verified?'<span class="rh-badge-verified">Verified</span>':'')+'</span></div>'+
          (s.rating?'<span class="rh-card-score '+scoreClass(s.rating)+'">'+s.rating+'<small>/10</small></span>':'')+
        '</div>'+
        (s.rating?'<div class="rh-card-bar"><span style="width:'+ratingPct+'%"></span></div>':'')+
        '<div class="rh-card-meta">'+
          (s.price?'<span class="rh-card-price">'+s.price+'</span>':'')+
          (s.type?'<span class="rh-card-type">'+s.type+'</span>':'')+dist+'</div>'+
        (s.bestfor?'<div class="rh-card-bestfor"><span>Best for</span> '+s.bestfor+'</div>':'')+
        ((s.categories&&s.categories.length)?'<div class="rh-card-cats">'+s.categories.slice(0,2).join(' &middot; ')+'</div>':'')+
        '<div class="rh-card-actions">'+
          '<a class="rh-card-visit" href="'+(s.url||'#')+'" target="_blank" rel="nofollow noopener">Visit site</a>'+
          '<a class="rh-card-detail" href="'+s.permalink+'">Review</a>'+
          '<label class="rh-card-compare"><input type="checkbox" data-id="'+s.id+'"'+(cmp?' checked':'')+'> Compare</label>'+
        '</div>'+
      '</div>';
    }).join('');
  }

  /* ---- Compare ---- */
  function updateCompareBar(){
    var bar=$('rhCompareBar'), items=$('rhCompareItems');
    if(!COMPARE.length){ bar.hidden=true; return; }
    bar.hidden=false;
    items.innerHTML = COMPARE.map(function(id){
      var s=ALL.find(function(x){return x.id===id;});
      return '<span class="rh-cb-item">'+(s?s.name:'')+' <button data-rm="'+id+'">&times;</button></span>';
    }).join('');
  }
  function toggleCompare(id){
    var i=COMPARE.indexOf(id);
    if(i>=0) COMPARE.splice(i,1);
    else { if(COMPARE.length>=3){ alert('You can compare up to 3 stores.'); return false; } COMPARE.push(id); }
    updateCompareBar(); return true;
  }
  function showCompare(){
    var rows=[['','']], stores=COMPARE.map(function(id){return ALL.find(function(x){return x.id===id;});}).filter(Boolean);
    if(stores.length<2){ alert('Select at least 2 stores to compare.'); return; }
    function row(label, fn){ return '<tr><th>'+label+'</th>'+stores.map(function(s){return '<td>'+fn(s)+'</td>';}).join('')+'</tr>'; }
    var html='<table class="rh-compare"><thead><tr><th>Store</th>'+stores.map(function(s){return '<th>'+(s.logo?'<img src="'+s.logo+'" width="22" height="22" style="vertical-align:middle;border-radius:4px"> ':'')+s.name+'</th>';}).join('')+'</tr></thead><tbody>'+
      row('Rating', function(s){return (s.rating||'-')+'/10';})+
      row('Stars', function(s){return '★'.repeat(Math.round(s.stars||s.rating/2))||'-';})+
      row('Price', function(s){return s.price||'-';})+
      row('Type', function(s){return s.type||'-';})+
      row('Verified', function(s){return s.verified?'Yes':'No';})+
      row('Best for', function(s){return s.bestfor||'-';})+
      row('Pros', function(s){return (s.pros&&s.pros.length)?s.pros.join('<br>'):'-';})+
      row('Cons', function(s){return (s.cons&&s.cons.length)?s.cons.join('<br>'):'-';})+
      row('', function(s){return '<a class="rh-visit" href="'+(s.url||'#')+'" target="_blank" rel="nofollow noopener">Visit</a>';})+
      '</tbody></table>';
    $('rhCompareTable').innerHTML=html;
    var mod=$('rhCompareModal'); mod.hidden=false; mod.style.display='flex';
  }
  function closeModal(){ var mod=$('rhCompareModal'); mod.hidden=true; mod.style.display='none'; }

  function setActiveChip(type){
    // mark the "All stores" chip (data-type) active, clear quick chips
    var chips=document.querySelectorAll('.rh-chip');
    chips.forEach(function(c){ c.classList.toggle('is-active', c.getAttribute('data-type')==='all'); });
  }

  /* ---- Events ---- */
  function bind(){
    $('rhSearch').addEventListener('input', function(e){ state.q=e.target.value; apply(); });
    document.querySelectorAll('.rh-chip').forEach(function(c){
      c.addEventListener('click', function(){
        document.querySelectorAll('.rh-chip').forEach(function(x){x.classList.remove('is-active');});
        c.classList.add('is-active');
        var q=c.getAttribute('data-quick');
        // reset quick-state each chip click
        state.minRating=0; state.verified=false; state.price=''; state.sort='rating';
        $('rhFiltRating').value=0; $('rhRatingVal').textContent='Any rating';
        $('rhFiltVerified').checked=false; $('rhFiltPrice').value=''; $('rhSort').value='rating';
        if(q==='top'){ state.minRating=9; $('rhFiltRating').value=9; $('rhRatingVal').textContent='9+'; }
        else if(q==='verified'){ state.verified=true; $('rhFiltVerified').checked=true; }
        else if(q==='budget'){ state.price='$'; $('rhFiltPrice').value='$'; }
        apply();
      });
    });
    $('rhFiltCat').addEventListener('change',function(e){ state.cat=e.target.value; apply(); });
    $('rhFiltRating').addEventListener('input',function(e){ state.minRating=+e.target.value; $('rhRatingVal').textContent=e.target.value>0?(e.target.value+'+'):'Any'; apply(); });
    $('rhFiltPrice').addEventListener('change',function(e){ state.price=e.target.value; apply(); });
    $('rhFiltVerified').addEventListener('change',function(e){ state.verified=e.target.checked; apply(); });
    $('rhSort').addEventListener('change',function(e){ state.sort=e.target.value; apply(); });
    function resetAll(){
      state={q:"",type:"all",cat:"",minRating:0,price:"",verified:false,sort:"rating"};
      $('rhSearch').value='';$('rhFiltCat').value='';$('rhFiltRating').value=0;$('rhRatingVal').textContent='Any rating';
      $('rhFiltPrice').value='';$('rhFiltVerified').checked=false;$('rhSort').value='rating';setActiveChip('all');apply();
    }
    $('rhReset').addEventListener('click', resetAll);

    // view toggle (grid / list)
    var grid=$('rhViewGrid'), list=$('rhViewList'), results=$('rhResults');
    if(grid&&list){
      grid.addEventListener('click',function(){ results.classList.remove('is-list'); grid.classList.add('is-active'); list.classList.remove('is-active'); });
      list.addEventListener('click',function(){ results.classList.add('is-list'); list.classList.add('is-active'); grid.classList.remove('is-active'); });
    }

    // clear an individual active filter
    document.addEventListener('click',function(e){
      var f=e.target.getAttribute&&e.target.getAttribute('data-clear');
      if(!f) return;
      if(f==='cat'){ state.cat=''; $('rhFiltCat').value=''; }
      else if(f==='rating'){ state.minRating=0; $('rhFiltRating').value=0; $('rhRatingVal').textContent='Any rating'; }
      else if(f==='price'){ state.price=''; $('rhFiltPrice').value=''; }
      else if(f==='verified'){ state.verified=false; $('rhFiltVerified').checked=false; }
      apply();
    });
    document.addEventListener('change',function(e){
      if(e.target.matches('.rh-card-compare input')){
        if(!toggleCompare(+e.target.getAttribute('data-id'))) e.target.checked=false;
      }
    });
    document.addEventListener('click',function(e){
      if(e.target.matches('[data-rm]')){ toggleCompare(+e.target.getAttribute('data-rm')); render(); }
    });
    $('rhCompareBtn').addEventListener('click',showCompare);
    $('rhCompareClear').addEventListener('click',function(){ COMPARE=[]; updateCompareBar(); render(); });
    $('rhModalClose').addEventListener('click',closeModal);
    $('rhCompareModal').addEventListener('click',function(e){ if(e.target===this) closeModal(); });
    document.addEventListener('keydown',function(e){ if(e.key==='Escape') closeModal(); });
  }

  document.addEventListener('DOMContentLoaded',function(){ bind(); fetchStores(); });
})();
