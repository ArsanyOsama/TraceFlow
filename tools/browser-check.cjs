const fs=require('fs');const path=require('path');
const {chromium}=require(process.env.TRACEFLOW_PLAYWRIGHT||'C:/Program Files/WindowsApps/OpenAI.CodexPrimaryRuntime.v26-1210-742-0_26.1210.742.0_x64__3k8sg7r9htsxt/dependencies/node/node_modules/playwright');
(async()=>{
 const browser=await chromium.launch({headless:true,executablePath:process.env.TRACEFLOW_CHROME||'C:/Program Files/Google/Chrome/Application/chrome.exe'});const results=[];const flavor=process.env.TRACEFLOW_BROWSER_NAME||'Chrome';const out=flavor==='Chrome'?'docs/testing/screenshots':'docs/testing/screenshots-edge';fs.mkdirSync(out,{recursive:true});
 try{
  for(const [app,port,email] of [['operations',8000,'manager@traceflow.test'],['quality',8001,'quality@traceflow.test']]){
   const context=await browser.newContext({viewport:{width:1366,height:768}});const page=await context.newPage();
   await page.goto(`http://127.0.0.1:${port}/login`);await page.locator('#email').fill(email);await page.locator('#password').fill('TraceFlow-demo-2026!');await page.getByRole('button',{name:'Enter workspace'}).click();await page.waitForURL(`http://127.0.0.1:${port}/`);
   for(const route of app==='operations'?['dashboard','inventory','catalog','receive','transfer','dispatch','corrections','reports','password']:['dashboard','cases','recovery','reports']){
    const response=await page.goto(`http://127.0.0.1:${port}/${route}`);if(response.status()!==200)throw Error(`${app}/${route} HTTP ${response.status()}`);
    if(route==='dashboard'||route==='reports')await page.screenshot({path:`${out}/${app}-${route}-desktop.png`,fullPage:true});results.push({app,route,status:'PASS'});
   }
   if(app==='operations'){
    await page.goto(`http://127.0.0.1:${port}/catalog`);page.on('dialog',d=>d.accept());
    const form=page.locator('section.panel').filter({has:page.getByRole('heading',{name:'New product',exact:true})}).locator('form');
    await form.locator('[name=name]').fill('Browser interaction test');await form.locator('[name=sku]').fill('BROWSER-'+Date.now());await form.locator('[name=unit]').fill('box');await form.getByRole('button',{name:'Save and confirm'}).click();
    await page.locator('#feedback.alert-success').waitFor();results.push({app,workflow:'Catalog create through Blade form, CSRF and fetch adapter',status:'PASS'});
   }
   await page.setViewportSize({width:390,height:844});await page.goto(`http://127.0.0.1:${port}/dashboard`);await page.screenshot({path:`${out}/${app}-mobile.png`,fullPage:true});
   const overflow=await page.evaluate(()=>document.documentElement.scrollWidth>window.innerWidth);if(overflow)throw Error(`${app} page has horizontal overflow at 390px`);results.push({app,viewport:'390x844',status:'PASS',check:'No page overflow; screenshot captured. Does not prove every function usable.'});await context.close();
  }
  fs.writeFileSync(flavor==='Chrome'?'docs/testing/browser-results.json':'docs/testing/edge-results.json',JSON.stringify({browserName:flavor,executedAt:new Date().toISOString(),browser:await browser.version(),results},null,2));console.log(JSON.stringify(results));
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
