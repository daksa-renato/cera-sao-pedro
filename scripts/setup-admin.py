"""Cadastro inicial de administrador, sem senha nos argumentos ou no histórico."""
import getpass,json,subprocess
from pathlib import Path
root=Path(__file__).resolve().parent.parent
email=input('E-mail do administrador: ').strip()
name=input('Nome: ').strip()
password=getpass.getpass('Senha inicial: ')
confirm=getpass.getpass('Confirme a senha: ')
if password!=confirm:raise SystemExit('As senhas não conferem.')
subprocess.run(['php','scripts/create-admin.php'],cwd=root,input=json.dumps({'email':email,'name':name,'password':password}),text=True,check=True)
