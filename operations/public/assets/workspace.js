document.querySelectorAll('.table-filter').forEach(input=>input.addEventListener('input',()=>{const term=input.value.toLowerCase();input.closest('section').querySelectorAll('tbody tr').forEach(row=>row.hidden=!row.textContent.toLowerCase().includes(term))}));
document.querySelectorAll('.action-form').forEach(form=>form.addEventListener('submit',async event=>{
 event.preventDefault();const button=form.querySelector('button');if(!confirm('Confirm this action?'))return;
 const data=Object.fromEntries(new FormData(form));delete data._token;
 for(const key of ['qty','expected_version'])if(key in data)data[key]=Number(data[key]);
 if(data.roles)data.roles=data.roles.split(',').map(s=>s.trim());if('active' in data)data.active=data.active==='true';
 // Keep this ID and exact payload for uncertain retries. Never silently create a new mutation ID.
 if(!form.dataset.requestId)form.dataset.requestId=data.request_id||crypto.randomUUID();data.request_id=form.dataset.requestId;
 if(form.dataset.pendingPayload && form.dataset.pendingPayload!==JSON.stringify(data)){alert('An earlier outcome is uncertain. Restore original input or reconcile before changing it.');return}
 let uncertain=true;button.disabled=true;const feedback=document.querySelector('#feedback');
 try{const response=await fetch(form.action.replace('__id__',data.record_id||''),{method:form.dataset.method||'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body:JSON.stringify(data)});const result=await response.json();if(response.status<500)uncertain=false;
 if(!response.ok){if(response.status>=500)form.dataset.pendingPayload=JSON.stringify(data);else delete form.dataset.requestId;throw new Error(result.message||'Action rejected')}
 feedback.className='alert alert-success';feedback.textContent='Confirmed. '+JSON.stringify(result);form.dataset.pendingPayload='';delete form.dataset.requestId;
 const link=document.createElement('a');link.href=location.href;link.textContent=' Refresh records';feedback.append(link);
 }catch(error){feedback.className='alert alert-warning';feedback.textContent=error.message+' For a network or server failure, keep the same input and retry; no success is assumed.';if(uncertain)form.dataset.pendingPayload=JSON.stringify(data);else{delete form.dataset.pendingPayload;delete form.dataset.requestId}}finally{button.disabled=false;feedback.scrollIntoView({behavior:'smooth',block:'nearest'})}
}));
