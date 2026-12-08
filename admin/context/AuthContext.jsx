import React,{createContext,useContext,useEffect,useState} from 'react';
import {api} from '../../cms/api';
const AuthContext=createContext(null);
export function AuthProvider({children}){const [user,setUser]=useState(null);const [loading,setLoading]=useState(true);const [error,setError]=useState('');
 async function load(){setLoading(true);setError('');try{const r=await api('/session');setUser(r.user);}catch(e){if(e.status===401){setUser(null);setError('');}else setError(e.message);}finally{setLoading(false);}}
 useEffect(()=>{load();const expired=()=>setUser(null);window.addEventListener('cms-session-expired',expired);return()=>window.removeEventListener('cms-session-expired',expired);},[]);
 const login=async(email,password)=>{const r=await api('/auth/login',{method:'POST',body:{email,password}});setUser(r.user);setError('');};
 const logout=async()=>{await api('/auth/logout',{method:'POST',body:{}});setUser(null);};
 return <AuthContext.Provider value={{user,loading,error,login,logout,reload:load,updateUser:setUser}}>{children}</AuthContext.Provider>;
}
export const useAuth=()=>useContext(AuthContext);
