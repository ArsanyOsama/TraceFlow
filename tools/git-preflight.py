from pathlib import Path
import subprocess,re,json
names=subprocess.check_output(["git","diff","--cached","--name-only","-z"]).decode().split("\0")
findings=[]
for name in filter(None,names):
 p=Path(name)
 if any(part in {".runtime","vendor","node_modules",".dart_tool",".gradle",".idea"}for part in p.parts):findings.append(name+": excluded dependency/runtime")
 if p.name.startswith(".env") and p.name!=".env.example":findings.append(name+": private environment")
 if p.suffix.lower()in{".jks",".keystore",".zip"}:findings.append(name+": generated/archive/key material")
 data=subprocess.check_output(["git","show",":"+name])
 if re.search(rb"(?m)^-----BEGIN (?:RSA |EC |OPENSSH )?PRIVATE KEY-----\r?$",data):findings.append(name+": private key")
 if p.name==".env.example" and re.search(rb"(?m)^APP_KEY=base64:\S+",data):findings.append(name+": populated application key")
 if re.search(rb"\b(?:ghp_[A-Za-z0-9]{30,}|github_pat_[A-Za-z0-9_]{40,}|sk-proj-[A-Za-z0-9_-]{30,})",data):findings.append(name+": credential pattern")
assert not findings,findings
report={"files_reviewed":len(list(filter(None,names))),"credential_or_cache_findings":findings,"scope":"Staged names plus private-key/GitHub/OpenAI credential patterns and populated example APP_KEY; local demo passwords intentional. Not a comprehensive security audit.","destination":"Private ArsanyOsama/TraceFlow"}
Path("docs/audit/git-preflight.json").write_text(json.dumps(report,indent=2))
print(json.dumps(report))

