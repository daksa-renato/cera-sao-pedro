import React,{lazy,Suspense} from 'react';
import {createRoot} from 'react-dom/client';
import {loadApp} from './cms/load-app';
const App=lazy(()=>loadApp(()=>location.pathname.startsWith('/admin')?import('./admin/App'):import('./cms/SiteApp')));
const screen={minHeight:'100vh',display:'grid',placeContent:'center',gap:20,padding:32,background:'#f3eee5',color:'#3d3027',fontFamily:'system-ui',textAlign:'center'};
class AppRecovery extends React.Component{
 state={failed:false};
 static getDerivedStateFromError(){return {failed:true};}
 render(){return this.state.failed?<main style={screen} role="alert"><h1 style={{fontFamily:'Georgia,serif',fontWeight:400,fontSize:32,margin:0}}>Vamos tentar novamente?</h1><p style={{margin:0,maxWidth:'46ch'}}>Não foi possível abrir esta página. Seus conteúdos continuam salvos.</p><button type="button" style={{justifySelf:'center',padding:'14px 22px',border:0,background:'#3d3027',color:'#f3eee5',fontSize:16,cursor:'pointer'}} onClick={()=>location.reload()}>Recarregar página</button></main>:this.props.children;}
}
createRoot(document.getElementById('root')).render(<AppRecovery><Suspense fallback={<main style={screen} role="status"><img src="/brand/emblema-colorido.webp" alt="São Pedro Cerâmica" width="74" height="82" style={{objectFit:'contain',margin:'auto'}}/><p style={{margin:0}}>Carregando São Pedro Cerâmica…</p></main>}><App/></Suspense></AppRecovery>);
