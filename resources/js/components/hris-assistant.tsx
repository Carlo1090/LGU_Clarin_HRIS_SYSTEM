import { useState, type FormEvent } from 'react';
import { MessageCircle, Send, X } from 'lucide-react';

type Message = { role: 'assistant' | 'user'; content: string };
const greeting = 'Hello! I can help you find your way around the Clarin HRIS. What would you like to know?';
const suggestions = ['How do I sign in?', 'How do I request leave?', 'Where is my attendance?'];

export default function HrisAssistant() {
    const [open, setOpen] = useState(false);
    const [messages, setMessages] = useState<Message[]>([{ role: 'assistant', content: greeting }]);
    const [input, setInput] = useState('');
    const [loading, setLoading] = useState(false);

    async function ask(question: string) {
        const text = question.trim();
        if (!text || loading) return;
        setInput('');
        setMessages((current) => [...current, { role: 'user', content: text }]);
        setLoading(true);
        try {
            const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
            const response = await fetch('/assistant', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ message: text }),
            });
            if (!response.ok) throw new Error('Request failed');
            const data: { reply: string } = await response.json();
            setMessages((current) => [...current, { role: 'assistant', content: data.reply }]);
        } catch {
            setMessages((current) => [...current, { role: 'assistant', content: 'Sorry, I could not respond just now. Please try again or contact your HR office.' }]);
        } finally {
            setLoading(false);
        }
    }

    function submit(event: FormEvent) { event.preventDefault(); void ask(input); }

    return (
        <div className="fixed right-4 bottom-4 z-[100] font-sans sm:right-6 sm:bottom-6">
            {open && (
                <section id="hris-assistant" aria-label="HRIS assistant" className="mb-3 flex h-[min(34rem,70vh)] w-[min(23rem,calc(100vw-2rem))] flex-col overflow-hidden rounded-2xl border border-emerald-100 bg-white text-slate-800 shadow-2xl">
                    <header className="flex items-center justify-between bg-emerald-900 px-5 py-4 text-white">
                        <div><h2 className="font-semibold">Clarin HRIS Assistant</h2><p className="text-xs text-emerald-100">Here to help you navigate</p></div>
                        <button type="button" onClick={() => setOpen(false)} aria-label="Close assistant" className="rounded-lg p-2 hover:bg-emerald-800"><X size={19} /></button>
                    </header>
                    <div className="flex-1 space-y-3 overflow-y-auto p-4" aria-live="polite">
                        {messages.map((message, index) => <div key={index} className={message.role === 'user' ? 'ml-auto max-w-[85%] rounded-2xl bg-emerald-800 px-4 py-3 text-sm text-white' : 'mr-auto max-w-[90%] rounded-2xl bg-slate-100 px-4 py-3 text-sm text-slate-800'}>{message.content}</div>)}
                        {loading && <p className="text-sm text-slate-500">Thinking…</p>}
                        {messages.length === 1 && <div className="flex flex-wrap gap-2">{suggestions.map((question) => <button key={question} type="button" onClick={() => void ask(question)} className="rounded-full border border-emerald-200 px-3 py-2 text-left text-xs text-emerald-900 hover:bg-emerald-50">{question}</button>)}</div>}
                    </div>
                    <p className="px-4 text-xs text-slate-500">Please do not share personal or confidential information.</p>
                    <form onSubmit={submit} className="flex gap-2 p-4"><input value={input} onChange={(event) => setInput(event.target.value)} maxLength={500} aria-label="Your question" placeholder="Ask a question..." className="min-w-0 flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-700" /><button type="submit" disabled={loading || !input.trim()} aria-label="Send message" className="rounded-xl bg-emerald-800 p-3 text-white disabled:opacity-50"><Send size={17} /></button></form>
                </section>
            )}
            <button type="button" onClick={() => setOpen(!open)} aria-expanded={open} aria-controls="hris-assistant" aria-label={open ? 'Close HRIS assistant' : 'Open HRIS assistant'} className="ml-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-900 text-white shadow-xl hover:bg-emerald-800">{open ? <X /> : <MessageCircle />}</button>
        </div>
    );
}
