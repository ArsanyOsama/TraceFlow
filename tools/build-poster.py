import pathlib,json,html
root=pathlib.Path('docs/poster');data=json.loads((root/'poster-content.json').read_text())
team=''.join('<div class="team-member"><strong>'+html.escape(p['name'])+'</strong><span>'+p['student_id']+'</span></div>' for p in data['team'])
s=(root/'poster-template.html').read_text(encoding='utf-8-sig').replace('__TEAM__',team)
(root/'TraceFlow-Poster.html').write_text(s,encoding='utf-8')
