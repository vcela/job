// Czech Th!s footer credit: Tuk says a different line on every hover.
export function initCtCredit() {
  var L={
    cs:['Kód psal Andy, chyby hledal Tuk.','Ahoj, já jsem Tuk. Tenhle web jsem kontroloval zobákem.','Všechny pixely jsou na svém místě. Přepočítal jsem je.','Andy je jen jeden formulář daleko. Já jsem tady.','Z papíru jsem já, z kódu je tenhle web.','Kapr tu plave proti proudu. Já radši letím.'],
    en:['Andy wrote the code, Tuk hunted the bugs.','Hi, I am Tuk. I checked this site with my beak.','Every pixel is in place. I counted.','Andy is just one form away. I am right here.','Made of paper: me. Made of code: this site.','The koi here swims upstream. I prefer to fly.']
  };
  document.querySelectorAll('[data-ct-credit]').forEach(function(a){
    var lang=(a.closest('[lang]')||document.documentElement).lang.slice(0,2)==='cs'?'cs':'en';
    var lines=L[lang],b=a.querySelector('.ct-bub'),i=Math.floor(Math.random()*lines.length);
    if(lang==='en'){a.href='https://czech-this.com/en/';a.querySelector('[data-ct-text]').textContent='Made by';}
    function next(){b.textContent=lines[i++%lines.length];}
    next();
    a.addEventListener('mouseleave',function(){setTimeout(next,260);});
    a.addEventListener('blur',next);
  });
}
