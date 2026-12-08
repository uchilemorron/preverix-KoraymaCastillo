"""Prueba del transporte MCP real y de la aplicación local. No acepta planes."""
import asyncio, json, re, sys
from pathlib import Path
import requests
from mcp import ClientSession, StdioServerParameters
from mcp.client.stdio import stdio_client

BASE = "http://localhost/preverix-KoraymaCastillo/public/"
async def main():
    http = requests.Session()
    def get(path):
        r = http.get(BASE+path, timeout=15)
        r.raise_for_status()
        assert not re.search(r"Fatal error|Warning:|Notice:", r.text)
        return r
    audit = get("api/auditoria.php").json()
    page = get("?r=auditoria").text
    assert page.count("<summary>")==len(audit["celdas"])==9
    for c in audit["celdas"]:
        cargo = "cargo" if c["cargos"] == 1 else "cargos"
        evidencia = "afirmación" if c["afirmaciones"] == 1 else "afirmaciones"
        assert f'{c["cargos"]} {cargo} · {c["afirmaciones"]} {evidencia}' in page
    assert all(v["motivo"] and v["tarea_correctiva"] for v in audit["vacios"])
    links = re.findall(r'href="([^"]*r=detalle[^"]*)"',page)
    assert links and 'Simulado' in page
    from urllib.parse import urljoin
    from html import unescape
    for link in links:
        r=http.get(urljoin(BASE,unescape(link)),timeout=15)
        assert r.ok and "DEMO-" in r.text
    print("Mapa y enlaces P3",len(links))
    csrf=re.search(r'name="csrf" value="([^"]+)"',page)[1]
    n=audit["total_vacios"]
    for mode,left in [('una',max(0,n-1)),('todas',0)]:
        r=http.post(BASE+"?r=auditoria",data=dict(csrf=csrf,modo=mode),timeout=15)
        expected=f"Vacíos detectados: {left}" if left else "Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos"
        assert r.ok and expected in r.text and "cobertura total" not in r.text.lower()
        if mode=="una" and n:
            assert r.text.count('<td class="d5-fuerte">')==page.count('<td class="d5-fuerte">')+1
        assert get("api/auditoria.php").json()==audit
        print(mode,expected,"rollback OK")
    for route in ["plan","reporte","informes"]:
        get("?r="+route)
    canal="https://www.lasbambas.com/index.php/proveedores-registro-de-proveedores"
    acciones=["Registro","Categoría","Interlocutor","Presentación","Evaluación","Solicitud de cotización"]
    plan=dict(advertencia="El plan no garantiza una solicitud de cotización.",
              vacios_que_limitan_el_plan=["DEMO de validación"],
              plan_r01=[dict(paso=i,accion="DEMO · Verificar "+a,cargo_o_canal=canal,
                             pertinencia="alta",confianza="confirmado_cliente",
                             afirmaciones_citadas=["AF-3"],es_verificacion=True,simulado=True)
                        for i,a in enumerate(acciones,1)])
    endpoint=BASE+"?r=plan"
    assert http.post(endpoint,data={"modo":"validar"},timeout=10).status_code==403
    def preview():
        return http.post(endpoint,data=dict(csrf=csrf,modo="validar",json=json.dumps(plan)),timeout=10)
    assert "Aceptar plan" in preview().text
    plan["plan_r01"][0]["afirmaciones_citadas"]=[]
    rejected=preview()
    assert "Propuesta rechazada" in rejected.text and "Aceptar plan" not in rejected.text
    print("CSRF, revisión previa y rechazo sin cita OK")
    for payload in ["","x"*1001]:
        assert http.post(BASE+"api/informe.php",json={"resumen":payload},timeout=10).status_code==422
    server=StdioServerParameters(command=sys.executable,args=[str(Path(__file__).resolve().parents[1]/"mcp/servidor.py")])
    async with stdio_client(server) as streams, ClientSession(*streams) as client:
        await client.initialize()
        names={t.name for t in (await client.list_tools()).tools}
        assert names=={"buscar_cargos","ver_afirmaciones","ver_vacios","ver_expediente"}
        for name in sorted(names):
            result=await client.call_tool(name,{"codigo":"DEMO-C01"} if name=="ver_afirmaciones" else {})
            assert not result.isError and result.content,name
            data=result.structuredContent or json.loads(result.content[0].text)
            if name=="ver_vacios":
                assert data["total_vacios"]==n
                assert [(v["estado"],v["tarea_correctiva"]) for v in data["celdas"]]==[(v["estado"],v["tarea_correctiva"]) for v in audit["celdas"]]
            if name=="ver_expediente":
                assert len(data["acciones_base_r01"])==6 and data["canal_oficial"]
            if name=="ver_afirmaciones":
                assert data["afirmaciones"]
            print(name,"OK")
if __name__=="__main__":
    asyncio.run(main())
