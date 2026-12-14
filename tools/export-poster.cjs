const fs=require('fs');const path=require('path');const {pathToFileURL}=require('url');
const {chromium}=require(process.env.TRACEFLOW_PLAYWRIGHT||'C:/Program Files/WindowsApps/OpenAI.CodexPrimaryRuntime.v26-1210-742-0_26.1210.742.0_x64__3k8sg7r9htsxt/dependencies/node/node_modules/playwright');
(async()=>{
 const browser=await chromium.launch({headless:true,executablePath:process.env.TRACEFLOW_CHROME||'C:/Program Files/Google/Chrome/Application/chrome.exe'});
 try{
 const page=await browser.newPage({viewport:{width:3402,height:3780},deviceScaleFactor:1});await page.goto(pathToFileURL(path.resolve('docs/poster/TraceFlow-Poster.html')).href);await page.evaluate(()=>document.fonts.ready);
 const audit=await page.evaluate(()=>{const poster=document.querySelector('.poster').getBoundingClientRect();return {poster:{width:poster.width,height:poster.height},images:[...document.images].map(i=>({source:i.getAttribute('src'),loaded:i.complete&&i.naturalWidth>0,width:i.naturalWidth,height:i.naturalHeight})),sections:[...document.querySelectorAll('.institutional,.hero,.top-grid,.workflow,.screens,.engineering,.footer,.brand-footer')].map(e=>({class:e.className,top:e.getBoundingClientRect().top,bottom:e.getBoundingClientRect().bottom})),overflow:[...document.querySelectorAll('.hero,.architecture,.workflow,.engineering')].map(e=>({class:e.className,scrollHeight:e.scrollHeight,clientHeight:e.clientHeight}))}});
 if(audit.images.some(i=>!i.loaded))throw Error('Poster image failed to load');
 if(audit.sections.some(s=>s.bottom>audit.poster.height))throw Error('Poster content extends beyond trim');
 await page.screenshot({path:'docs/poster/TraceFlow-Poster-full.png',fullPage:true});
 await page.pdf({path:'docs/poster/TraceFlow-Poster-90x100cm.pdf',printBackground:true,preferCSSPageSize:true,tagged:true});
 fs.writeFileSync('docs/poster/layout-audit.json',JSON.stringify(audit,null,2));console.log(JSON.stringify(audit));
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
