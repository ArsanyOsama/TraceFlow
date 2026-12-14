"""Validate actual human observations, aggregate original MAN records, and update LaTeX. No outcomes inferred from expectations."""
from pathlib import Path
import csv,json,re,datetime
root=Path(__file__).resolve().parent.parent
folder=root/'docs/testing/manual'
def read(p):return list(csv.DictReader(p.open(encoding='utf-8-sig',newline='')))
def write(p,rows,fields):
 with p.open('w',newline='',encoding='utf-8-sig')as f:
  w=csv.DictWriter(f,fieldnames=fields);w.writeheader();w.writerows(rows)
def seconds(value):
 parts=value.split(':')
 if len(parts)not in [2,3]or any(not p.isdigit()for p in parts):raise ValueError('Use MM:SS or HH:MM:SS timestamps')
 return sum(int(x)*60**i for i,x in enumerate(reversed(parts)))
rows=read(folder/'observations.csv')
for row in rows:
 status=row['Status'].strip().upper()
 if status not in ['NOT RUN','PASS','FAIL','BLOCKED']:raise ValueError('Invalid status '+row['Walkthrough ID'])
 row['Status']=status
 if status!='NOT RUN':
  for field in ['Actual result','Tester','Execution date']:
   if not row[field].strip():raise ValueError(row['Walkthrough ID']+' needs '+field)
 if status=='PASS':
  video=(root/row['Video file']).resolve()
  if not video.is_relative_to(root)or not video.is_file()or video.stat().st_size==0:raise ValueError('Real in-workspace video required for '+row['Walkthrough ID'])
  if seconds(row['Video end'])<=seconds(row['Video start']):raise ValueError('Invalid time range '+row['Walkthrough ID'])
official=read(root/'docs/testing/manual-cases.csv')
for record in official:
 relevant=[x for x in rows if record['Test ID']in x['Official test ID'].split('/')]
 states=[x['Status']for x in relevant]
 if relevant and all(x=='PASS'for x in states):record['Status']='PASS'
 elif 'FAIL'in states:record['Status']='FAIL'
 elif 'BLOCKED'in states:record['Status']='BLOCKED'
 elif all(x=='NOT RUN'for x in states):record['Status']='NOT RUN'
 else:record['Status']='IN PROGRESS'
 done=[x for x in relevant if x['Status']!='NOT RUN']
 record['Actual result']='; '.join(x['Walkthrough ID']+': '+x['Actual result']for x in done)
 record['Tester']='; '.join(sorted(set(x['Tester']for x in done)))
 record['Execution date']='; '.join(sorted(set(x['Execution date']for x in done)))
 record['Evidence']='; '.join(x['Walkthrough ID']+' '+x['Video file']+' '+x['Video start']+'-'+x['Video end']for x in done if x['Video file'])
write(root/'docs/testing/manual-cases.csv',official,official[0].keys())
idx=[{'Walkthrough ID':x['Walkthrough ID'],'Official test ID':x['Official test ID'],'Video file':x['Video file'],'Start timestamp':x['Video start'],'End timestamp':x['Video end'],'Observed outcome':x['Actual result'],'Tester':x['Tester'],'Date':x['Execution date']}for x in rows if x['Status']!='NOT RUN']
fields=['Walkthrough ID','Official test ID','Video file','Start timestamp','End timestamp','Observed outcome','Tester','Date']
write(folder/'video-evidence-index.csv',idx,fields)
def tex(s):
 s=s.replace('\\','/').replace('\u2013','--').replace('\u2014','---')
 for a,b in [('&',r'\&'),('_',r'\_'),('%',r'\%'),('#',r'\#')]:s=s.replace(a,b)
 return s
t=r"""\begin{landscape}
\begingroup\footnotesize\setlength{\tabcolsep}{3pt}\renewcommand{\arraystretch}{1.1}
\begin{longtable}{p{.08\linewidth}p{.13\linewidth}p{.18\linewidth}p{.21\linewidth}p{.19\linewidth}p{.15\linewidth}}
\toprule\rowcolor{mint}\textbf{ID / module} & \textbf{Requirement / objective} & \textbf{Preconditions / input} & \textbf{Manual procedure} & \textbf{Expected result} & \textbf{Observed / status / evidence}\\\midrule\endfirsthead
\toprule\textbf{ID / module} & \textbf{Requirement / objective} & \textbf{Preconditions / input} & \textbf{Manual procedure} & \textbf{Expected result} & \textbf{Observed / status / evidence}\\\midrule\endhead\bottomrule\endfoot
"""
for x in official:
 cells=[x['Test ID']+' / '+x['Module'],x['Requirement']+'. '+x['Objective'],x['Preconditions']+'. '+x['Test data'],x['Steps'],x['Expected result'],(x['Actual result']or'Awaiting execution')+'. '+x['Status']+'. Tester/date/video: '+(x['Tester']+' '+x['Execution date']+' '+x['Evidence']if x['Evidence']else'not recorded')]
 t+=' & '.join(tex(s)for s in cells)+r'\\'+'\n'
t+=r'\end{longtable}\endgroup\end{landscape}'+'\n'
(root/'docs/srs/sections/manual-results.tex').write_text(t,encoding='utf-8')
participants=read(root/'docs/testing/usability/participants.csv');complete=[];passed=[]
for x in participants:
 required=['Representative operator basis','Consent/date','Introduction minutes','Receipt completed','Own batch located','Combined seconds','Assistance','Observed by']
 if not all(x[k].strip()for k in required):continue
 sec=float(x['Combined seconds']);intro=float(x['Introduction minutes'])
 if sec<=0:raise ValueError('Positive observed time required')
 ok=intro==5 and x['Receipt completed'].lower()=='yes' and x['Own batch located'].lower()=='yes' and x['Assistance'].lower()in ['no','none'] and sec<=180
 complete.append(x['Participant code'])
 if ok:passed.append(x['Participant code'])
study={'criterion':'NFR-06/AC-36: at least4/5, five-minute intro, both receipt+lookup unaided within180seconds','observed_complete':len(complete),'met_criterion':len(passed),'status':('PASS'if len(passed)>=4 else'FAIL')if len(complete)==5 else'PENDING'}
(root/'docs/testing/usability/results.json').write_text(json.dumps(study,indent=2))
summary={'updated_at':datetime.datetime.now(datetime.timezone.utc).isoformat(),'walkthrough_counts':{s:sum(x['Status']==s for x in rows)for s in ['PASS','FAIL','BLOCKED','NOT RUN']},'official_statuses':{x['Test ID']:x['Status']for x in official},'usability':study}
(folder/'execution-summary.json').write_text(json.dumps(summary,indent=2));print(json.dumps(summary,indent=2))
