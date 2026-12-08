"""Cria somente o banco local de desenvolvimento da São Pedro Cerâmica."""
import json,os,secrets,subprocess
from pathlib import Path
root=Path(__file__).resolve().parent.parent
private=root.parent/'sao-pedro-private'
private.mkdir(exist_ok=True,mode=0o700)
cluster=private/'postgres'
port='55437'
config=private/'config.php'
if config.exists():
 if (cluster/'PG_VERSION').exists():
  check=subprocess.run(['pg_ctl','-D',str(cluster),'status'],capture_output=True)
  if check.returncode:
   Path('/private/tmp/sao-pedro-pg').mkdir(exist_ok=True,mode=0o700)
   subprocess.run(['pg_ctl','-D',str(cluster),'-l',str(private/'postgres.log'),'-o',f'-h 127.0.0.1 -p {port} -k /private/tmp/sao-pedro-pg','-w','start'],check=True,stdout=subprocess.DEVNULL)
 print('Banco local pronto. Credenciais existentes preservadas.')
 raise SystemExit(0)
password=secrets.token_urlsafe(32)
passwordfile=private/'init-password'
passwordfile.write_text(password+'\n');passwordfile.chmod(0o600)
try:
 if not (cluster/'PG_VERSION').exists():
  subprocess.run(['initdb','-D',str(cluster),'--username=sao_pedro_local','--encoding=UTF8','--locale=C','--auth-local=trust','--auth-host=scram-sha-256','--pwfile',str(passwordfile)],check=True,stdout=subprocess.DEVNULL)
finally: passwordfile.unlink(missing_ok=True)
Path('/private/tmp/sao-pedro-pg').mkdir(exist_ok=True,mode=0o700)
subprocess.run(['pg_ctl','-D',str(cluster),'-l',str(private/'postgres.log'),'-o',f'-h 127.0.0.1 -p {port} -k /private/tmp/sao-pedro-pg','-w','start'],check=True,stdout=subprocess.DEVNULL)
subprocess.run(['psql','-h','/private/tmp/sao-pedro-pg','-p',port,'-U','sao_pedro_local','-d','postgres','-v','ON_ERROR_STOP=1'],input="ALTER ROLE sao_pedro_local PASSWORD '"+password+"';\n",text=True,check=True,stdout=subprocess.DEVNULL)
env={**os.environ,'PGPASSWORD':password}
subprocess.run(['createdb','-h','127.0.0.1','-p',port,'-U','sao_pedro_local','sao_pedro_cms'],env=env,check=True)
# Segredos apenas no arquivo privado (fora do projeto e da pasta pública).
values={'CMS_DATABASE_DSN':f'pgsql:host=127.0.0.1;port={port};dbname=sao_pedro_cms','CMS_DATABASE_USER':'sao_pedro_local','CMS_DATABASE_PASSWORD':password,'SITE_URL':'http://192.168.15.12:5173','RESEND_API_KEY':'','RESEND_FROM':'São Pedro Cerâmica <formularios@saopedroceramica.com.br>'}
config.write_text('<?php\nreturn '+ 'json_decode('+repr(json.dumps(values,ensure_ascii=False))+', true);\n')
config.chmod(0o600)
print('Banco local da São Pedro Cerâmica iniciado. Credenciais salvas somente na pasta privada.')
