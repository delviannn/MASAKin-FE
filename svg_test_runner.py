from docx import Document

p = r"C:\Users\nurha\MASAKIN-FE\test.svg"
open(p, "w").write(
    '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="50">'
    '<rect width="100" height="50" fill="red"/>'
    "</svg>"
)

d = Document()

try:
    d.add_picture(p)
    d.save(r"C:\Users\nurha\MASAKIN-FE\test_svg.docx")
    print("ok")
except Exception as e:
    print(type(e).__name__, e)
