import React, { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import axios from 'axios';

export default function Dashboard({ auth }) {
    // Estados da Interface
    const [messages, setMessages] = useState([]);
    const [inputAsk, setInputAsk] = useState('');
    const [modo, setModo] = useState('normal'); // normal, internet, documento
    const [isLoading, setIsLoading] = useState(false);

    // ID de teste (depois ligamos isto à Sidebar de histórico)
    const currentChatId = 1; 

    const sendMessage = async (e) => {
        e.preventDefault();
        if (!inputAsk.trim() || isLoading) return;

        // 1. Adiciona a mensagem do utilizador ao ecrã instantaneamente
        const userMsg = { role: 'user', content: inputAsk };
        setMessages((prev) => [...prev, userMsg]);
        setInputAsk('');
        setIsLoading(true);

        try {
            // 2. Chama o seu ChatController
            const response = await axios.post('/chat/send', {
                chat_id: currentChatId,
                ask: userMsg.content,
                modo: modo
            });

            // 3. Adiciona a resposta da IA ao ecrã
            const aiMsg = { role: 'assistant', content: response.data.response };
            setMessages((prev) => [...prev, aiMsg]);

        } catch (error) {
            console.error("Erro ao enviar mensagem:", error);
            setMessages((prev) => [...prev, { role: 'assistant', content: 'Desculpe, ocorreu um erro na comunicação.' }]);
        } finally {
            setIsLoading(false);
        }
    };

    return (
        <AuthenticatedLayout user={auth.user}>
            <Head title="GEMA IA" />

            <div className="py-8 bg-gray-50 dark:bg-gray-900 min-h-[calc(100vh-65px)] flex flex-col font-sans">
                <div className="max-w-4xl w-full mx-auto sm:px-6 lg:px-8 flex-1 flex flex-col">
                    
                    {/* Palco Principal - Área de Mensagens */}
                    <div className="flex-1 bg-white dark:bg-gray-800 shadow-sm sm:rounded-t-3xl border border-b-0 border-gray-100 dark:border-gray-700 overflow-hidden flex flex-col relative">
                        
                        <div className="flex-1 p-6 overflow-y-auto space-y-6">
                            {messages.length === 0 ? (
                                <div className="h-full flex items-center justify-center text-gray-400 dark:text-gray-500 font-light">
                                    Como posso ajudar hoje?
                                </div>
                            ) : (
                                messages.map((msg, index) => (
                                    <div key={index} className={`flex ${msg.role === 'user' ? 'justify-end' : 'justify-start'}`}>
                                        <div className={`max-w-[80%] rounded-2xl px-5 py-3.5 text-sm md:text-base leading-relaxed ${
                                            msg.role === 'user' 
                                                ? 'bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900 rounded-br-sm shadow-md' 
                                                : 'bg-gray-100 text-gray-800 dark:bg-gray-700/50 dark:text-gray-200 rounded-bl-sm'
                                        }`}>
                                            {msg.content}
                                        </div>
                                    </div>
                                ))
                            )}
                            
                            {isLoading && (
                                <div className="flex justify-start">
                                    <div className="bg-gray-50 dark:bg-gray-800/50 text-gray-500 px-5 py-3.5 rounded-2xl rounded-bl-sm text-sm animate-pulse flex space-x-2">
                                        <div className="w-2 h-2 bg-gray-400 rounded-full"></div>
                                        <div className="w-2 h-2 bg-gray-400 rounded-full delay-75"></div>
                                        <div className="w-2 h-2 bg-gray-400 rounded-full delay-150"></div>
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>

                    {/* A Omnibar (Input e Controlos) */}
                    <div className="bg-white dark:bg-gray-800 shadow-sm sm:rounded-b-3xl border border-gray-100 dark:border-gray-700 p-4">
                        <form onSubmit={sendMessage} className="relative">
                            
                            {/* Seletores de Modo (Pills) */}
                            <div className="flex gap-2 mb-3 px-2">
                                {['normal', 'internet', 'documento'].map((m) => (
                                    <button
                                        key={m}
                                        type="button"
                                        onClick={() => setModo(m)}
                                        className={`px-3 py-1.5 text-xs font-medium rounded-full transition-all duration-200 ${
                                            modo === m 
                                            ? 'bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900 shadow-sm' 
                                            : 'bg-gray-100 text-gray-500 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-400 border border-gray-200 dark:border-gray-700'
                                        }`}
                                    >
                                        {m.charAt(0).toUpperCase() + m.slice(1)}
                                    </button>
                                ))}
                            </div>

                            {/* Caixa de Texto */}
                            <div className="relative flex items-center">
                                <input
                                    type="text"
                                    value={inputAsk}
                                    onChange={(e) => setInputAsk(e.target.value)}
                                    placeholder="Escreva a sua mensagem..."
                                    className="w-full bg-gray-50 dark:bg-gray-900 border-0 focus:ring-0 rounded-2xl py-4 pl-5 pr-16 text-gray-900 dark:text-gray-100 placeholder-gray-400"
                                    disabled={isLoading}
                                />
                                <button
                                    type="submit"
                                    disabled={!inputAsk.trim() || isLoading}
                                    className="absolute right-2 p-2 bg-gray-900 dark:bg-gray-100 text-white dark:text-gray-900 rounded-xl hover:opacity-90 disabled:opacity-50 transition-opacity"
                                >
                                    <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                                    </svg>
                                </button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </AuthenticatedLayout>
    );
}