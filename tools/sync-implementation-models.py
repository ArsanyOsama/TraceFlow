from pathlib import Path
import re
root=Path(__file__).resolve().parent.parent
style="""@startuml
!pragma layout smetana
skinparam backgroundColor #F2F5F4
skinparam defaultFontName Arial
skinparam ArrowColor #102D36
skinparam classBackgroundColor #E2F3ED
skinparam classBorderColor #258F80
skinparam packageBorderColor #102D36
skinparam shadowing false
"""
def class_block(app,relative):
 source=(root/app/"app"/relative).read_text(encoding="utf-8-sig")
 name=re.search(r'\bclass\s+(\w+)',source).group(1)
 members=[]
 for match in re.finditer(r'\b(private|protected|public)\s+(?:readonly\s+)?([\w\\?]+)\s+\$(\w+)',source):
  visibility,kind,field=match.groups()
  members.append(("-"if visibility=="private"else"#"if visibility=="protected"else"+")+field+" : "+kind)
 for match in re.finditer(r'\b(private|protected|public)\s+\$(\w+)\s*=\s*([^;\n]+);',source):
  visibility,field,value=match.groups()
  if len(value)<45:members.append(("#"if visibility=="protected"else"-"if visibility=="private"else"+")+field+" = "+value)
 for match in re.finditer(r'\bpublic\s+(?:static\s+)?function\s+(\w+)\s*\(([^)]*)\)\s*(?::\s*([\w\\?]+))?',source):
  method,args,returns=match.groups()
  parameters=[]
  for raw in args.split(','):
   m=re.search(r'(?:(\??[\w\\]+)\s+)?\$(\w+)',raw.strip())
   if m:parameters.append(m.group(2)+(":"+m.group(1)if m.group(1)else""))
  members.append("+"+method+"("+", ".join(parameters)+")"+(" : "+returns if returns else""))
 return "class "+name+" {\n  "+"\n  ".join(dict.fromkeys(members))+"\n}\n"
specs={
 "MVC-OPS":("operations",{
  "Presentation":["Http/Controllers/InventoryController.php","Http/Controllers/DispatchController.php","Http/Requests/ReceiptRequest.php","Http/Requests/DispatchRequest.php"],
  "Business":["Services/ReceiptService.php","Services/DispatchService.php","Services/FefoAllocator.php","Services/StockQuery.php","Services/StockCommand.php"],
  "Domain mappings":["Models/Product.php","Models/Batch.php"]},
 ["InventoryController --> ReceiptRequest","InventoryController --> ReceiptService","DispatchController --> DispatchRequest","DispatchController --> DispatchService","DispatchService --> FefoAllocator : delegates","FefoAllocator --> StockQuery","ReceiptService --> StockCommand","DispatchService --> StockCommand",'Product "1" -- "0..*" Batch : abstraction / occurrence']),
 "MVC-OPS-SAFETY":("operations",{
  "Presentation":["Http/Controllers/MovementController.php","Http/Controllers/QualityGatewayController.php","Http/Requests/TransferRequest.php"],
  "Business":["Services/TransferService.php","Services/HoldService.php","Services/ReturnService.php","Services/TraceService.php","Services/TraceSnapshot.php","Services/StockCommand.php","Services/StockQuery.php"]},
 ["MovementController --> TransferService","MovementController --> TransferRequest","QualityGatewayController --> HoldService","QualityGatewayController --> ReturnService","QualityGatewayController --> TraceService","TransferService --> StockCommand","TransferService --> StockQuery","HoldService --> StockCommand","ReturnService --> StockCommand","TraceService --> StockQuery","TraceService --> TraceSnapshot : constructs immutable value"]),
 "MVC-IDENTITY":("operations",{
  "Web and API":["Http/Controllers/WorkspaceController.php","Http/Controllers/SessionController.php","Http/Controllers/IdentityController.php","Http/Controllers/CatalogController.php","Http/Requests/IdentityRequest.php","Http/Requests/CatalogRequest.php"],
  "Business and identity":["Services/IdentityService.php","Services/CatalogService.php","Models/User.php"],
  "Boundary protection":["Http/Middleware/VerifyIdentity.php","Http/Middleware/RequireRole.php","Http/Middleware/VerifyService.php","Http/Middleware/ContractVersion.php"]},
 ["SessionController --> IdentityService","IdentityController --> IdentityService","IdentityController --> User","CatalogController --> CatalogRequest","CatalogController --> CatalogService","IdentityService --> User","VerifyIdentity --> IdentityService"]),
 "MVC-QRS":("quality",{
  "Presentation":["Http/Controllers/WorkspaceController.php","Http/Controllers/SessionController.php","Http/Controllers/CaseController.php"],
  "Business and integration":["Services/CaseService.php","Services/OperationsClient.php"],
  "Boundary protection":["Http/Middleware/VerifyIdentity.php","Http/Middleware/RequireRole.php","Http/Middleware/ContractVersion.php"]},
 ["CaseController --> CaseService","CaseService --> OperationsClient","WorkspaceController --> OperationsClient","SessionController --> OperationsClient","VerifyIdentity --> OperationsClient"])
}
for identifier,(app,packages,edges)in specs.items():
 out=style
 out+='title '+app.title()+' implementation / '+identifier+'\n'
 for package,files in packages.items():
  out+='package "'+package+'" {\n'
  for relative in files:out+=class_block(app,relative)
  out+='}\n'
 out+='\n'.join(edges)+'\n'
 out+='legend bottom\nActual public operations and declared/promoted attributes from PHP.\nFramework internals omitted; ERDs define persisted fields.\nCompanion views cover the remaining modules.\nendlegend\n'
 out+='@enduml\n'
 (root/"docs/uml"/(identifier+".puml")).write_text(out,encoding="utf-8")
p=root/"docs/uml/ARCH-02.puml";s=p.read_text(encoding="utf-8-sig").replace("source checkpoint; build pending","Android companion / REST v1");p.write_text(s,encoding="utf-8")
print("Four focused implementation class views generated from actual source.")

