import re
from markdown_it import MarkdownIt
import subprocess
import os
import json

with open("/koinon/mail-rendering/types.json", "r") as file:
    data = json.loads(file.read())

required_keys = [
    "mail-code",
    "mail-description",
    "mail-trigger-user",
    "mail-trigger-action",
]

table_rows = dict()
mail_descriptions = dict()
mail_codes = dict()

md = MarkdownIt('commonmark', {'breaks': True, 'html': True}).enable('table')

def processfile(file: str, type: str, preview_file: str, receivers: str):
    global table_rows, mail_descriptions
    print(f"processing file {file}...")
    with open("/koinon/src/" + file, "r") as f:
        contents = f.read()
    print(f"read {len(contents.split('\n'))} lines")
    phpdoc_comments = re.findall(r'/\*\*[\S\s]*?\*/', contents)
    print(f"found {len(phpdoc_comments)} phpdoc comment(s)")
    data = {}
    for comment in phpdoc_comments:
        declarations = re.findall(r'(?=@(\S*)(\s[\S\s]*?)(@|\*/))', comment)
        for declaration in declarations:
            name = declaration[0]
            value = re.sub(r"\n\s*\*", " ", declaration[1]).strip()
            data[name] = value
    if not set(required_keys).issubset(data.keys()):
        print(f"{file}: missing some keys! aborting processing this file...")
        return None
    ids = ""
    title = subprocess.check_output(["php", f"/koinon/mail-rendering/{preview_file}", file, "title"]).decode("utf-8")
    content = subprocess.check_output(["php", f"/koinon/mail-rendering/{preview_file}", file, "content"]).decode("utf-8")
    cs = set()
    contentCalls = re.findall(r"content\((\d+), '\w+'\)", content)
    for call in contentCalls:
        cs.add(call)
    ids = ",".join(cs)
    table_rows[data['mail-code']] = f"|{data['mail-code']}|{type}|{data['mail-trigger-user']}|{data['mail-trigger-action']}|{receivers}|{ids}|\n"
    mail_descriptions[data['mail-code']] = f"""
    <h3>Email {data['mail-code']}</h3>
    <p><strong>When is the email sent?</strong> {data['mail-trigger-action']}</p>
    <p><strong>Who receives the email?</strong> {receivers}</p>
    <p><strong>Description:</strong> {data['mail-description']}</p>
    <p><strong>Subject:</strong> {title}</p>
    <iframe sandbox="allow-same-origin allow-scripts" src="{data['mail-code']}.html" onload='javascript:(function(o){{o.style.height=o.contentWindow.document.body.scrollHeight+"px";}})(this);' style="height:200px;width:100%;border:1px solid black;overflow:hidden;"></iframe>
    """
    with open(f"/tmp/mails/{data['mail-code']}.html", "w") as f:
        f.write(content)
    return data['mail-code']

emailfiles = []
for type, type_info in data.items():
    mail_codes[type] = []
    if 'types' not in type_info:
        print(f"Skipping type '{type}' because it does not contain a 'types' key.")
        continue
    for classname, class_info in type_info['types'].items():
        result = subprocess.check_output(["grep", "-r", "extends " + classname], cwd="/koinon/src").decode("utf-8")
        for line in result.split("\n"):
            if len(line) == 0:
                continue
            file = line.split(":")[0]
            code = processfile(file, type, type_info['preview-file'], class_info['receivers'])
            if code is not None:
                mail_codes[type].append(code)

def printFile(file):
    subprocess.run([
        "google-chrome-stable",
        "--headless",
        "--no-sandbox",
        "--disable-gpu",
        f"--print-to-pdf=/tmp/mails/{file}.pdf",
        f"http://localhost:8080/{file}.html"
    ])

def makeFile(codes, filename, name):
    global table_rows, mail_descriptions
    table = """
|e-mail id|module|who triggers the action?|when the e-mail is sent|who receives the email?|relevant content ids|
|---------|------|------------------------|-----------------------|-----------------------|--------------------|
"""
    desc = ""
    for key in sorted(codes, key=lambda x: (re.sub(r'[^0-9]', '', x), x)):
        table += table_rows[key]
        desc += f'<div class="mail-page">{mail_descriptions[key]}</div>'

    # Write table.html
    html = f"""<!DOCTYPE html><html>
<head>
<link href='http://fonts.googleapis.com/css?family=Roboto' rel='stylesheet' type='text/css'>
<link rel="stylesheet" href="css/style.css">
<title>{name} email documentation</title>
<style>
@media print {{
    @page {{
        margin: 0;
        size: 210mm 297mm;
    }}
    .mail-page {{
        page-break-before: always;
        break-before: page;
    }}
}}
.mail-page:first-child {{
    page-break-before: auto;
    break-before: auto;
}}
</style>
</head>
<body>
<h1>Overview over {name} emails</h1>
{md.render(table)}
</body>
</html>"""
    with open("/tmp/mails/table.html", "w") as f:
        f.write(html)

   # Write detail.html
    html = f"""<!DOCTYPE html><html>
   <head>
   <link href='http://fonts.googleapis.com/css?family=Roboto' rel='stylesheet' type='text/css'>
   <link rel="stylesheet" href="css/style.css">
   <link rel="stylesheet" href="css/special.css">
   <title>{name} email documentation</title>
   <meta charset="utf-8">
   <style>
   @media print {{
       @page {{
           margin: 0;
           size: 210mm 297mm;
       }}
       .mail-page {{
           page-break-before: always;
           break-before: page;
       }}
       .mail-page:first-of-type {{
           page-break-before: auto;
           break-before: auto;
       }}
   }}
</style>
</head>
<body>
<h1>Detailed view of {name} emails</h1>
{desc}
</body>
</html>"""
    with open("/tmp/mails/detail.html", "w") as f:
        f.write(html)

    # Generate PDFs
    printFile("table")
    printFile("detail")

    # Merge PDFs
    subprocess.run([
        'qpdf',
        '--empty',
        '--pages',
        '/tmp/mails/table.pdf',
        '/tmp/mails/detail.pdf',
        '--',
        f'/output/{filename}',
    ])
    print(f"written to /output/{filename}")

# Start local web server
server = subprocess.Popen(["python", "-m", 'http.server', '8080'], cwd="/tmp/mails")

all_codes = []

for type in data:
    makeFile(mail_codes[type], f"{type}.pdf", type)
    all_codes += mail_codes[type]

makeFile(all_codes, "Summary.pdf", "all")

# Stop web server
server.kill()
