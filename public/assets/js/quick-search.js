(()=>{var d=(n,t)=>()=>(t||n((t={exports:{}}).exports,t),t.exports);var l=d(()=>{(function(){if(window.__animeQuickSearchBound)return;window.__animeQuickSearchBound=!0;function n(){let e=document.getElementById("ac-quick-search-modal");if(!e){e=document.createElement("div"),e.id="ac-quick-search-modal",e.className="fixed inset-0 z-[100] hidden items-start justify-center pt-24 px-4 bg-black/70 backdrop-blur-md",e.innerHTML=`
                <div class="w-full max-w-xl rounded-2xl border border-outline bg-surface-container shadow-2xl overflow-hidden">
                    <form id="ac-quick-search-form" class="flex items-center gap-3 px-4 py-3.5">
                        <span class="material-symbols-outlined text-primary">search</span>
                        <input id="ac-quick-search-input" type="text" autocomplete="off"
                            placeholder="Search anime titles... (Enter to browse, Esc to close)"
                            class="w-full bg-transparent text-main placeholder:text-muted outline-none text-sm font-medium" />
                        <kbd class="hidden sm:inline-block px-2 py-0.5 text-[10px] font-bold uppercase rounded bg-surface-highest text-muted border border-outline">ESC</kbd>
                    </form>
                </div>
            `,document.body.appendChild(e),e.addEventListener("click",function(c){c.target===e&&t()});let s=e.querySelector("#ac-quick-search-form"),r=e.querySelector("#ac-quick-search-input");s.addEventListener("submit",function(c){c.preventDefault();let o=(r.value||"").trim();t();let a=o?`/anime/browse?q=${encodeURIComponent(o)}`:"/anime/browse";typeof window.spaNavigate=="function"?window.spaNavigate(a):window.location.href=a})}e.classList.remove("hidden"),e.classList.add("flex");let i=e.querySelector("#ac-quick-search-input");i&&(i.value="",setTimeout(()=>i.focus(),10))}function t(){let e=document.getElementById("ac-quick-search-modal");e&&(e.classList.add("hidden"),e.classList.remove("flex"))}window.addEventListener("keydown",function(e){(e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==="k"?(e.preventDefault(),n()):e.key==="Escape"&&t()}),window.AnimeQuickSearch={open:n,close:t}})()});l();})();
