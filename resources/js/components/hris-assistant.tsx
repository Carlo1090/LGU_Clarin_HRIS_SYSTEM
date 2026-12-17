import {
    useEffect,
    useRef,
    useState,
    type FormEvent,
    type KeyboardEvent,
} from 'react';
import { ArrowUp, MessageCircle, Sparkles, Trash2, X } from 'lucide-react';
import './hris-assistant.css';

type Message = { role: 'assistant' | 'user'; content: string };
const suggestions = [
    'How do I sign in?',
    'How do I request leave?',
    'Where is my attendance?',
    'Where can I find my payslips?',
    'Who are the developers?',
];

export default function HrisAssistant() {
    const [open, setOpen] = useState(false);
    const [messages, setMessages] = useState<Message[]>([]);
    const [input, setInput] = useState('');
    const [loading, setLoading] = useState(false);
    const launcher = useRef<HTMLButtonElement>(null);
    const transcript = useRef<HTMLDivElement>(null);
    const textarea = useRef<HTMLTextAreaElement>(null);

    useEffect(() => {
        if (open) textarea.current?.focus();
    }, [open]);
    useEffect(() => {
        transcript.current?.scrollTo({ top: transcript.current.scrollHeight });
    }, [messages, loading]);

    function close() {
        setOpen(false);
        launcher.current?.focus();
    }
    async function ask(question: string) {
        const text = question.trim();
        if (!text || loading) return;
        setInput('');
        setMessages((current) => [...current, { role: 'user', content: text }]);
        setLoading(true);
        try {
            const token =
                document.querySelector<HTMLMetaElement>(
                    'meta[name="csrf-token"]',
                )?.content ?? '';
            const response = await fetch('/assistant', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: JSON.stringify({ message: text }),
            });
            if (!response.ok) throw new Error('Request failed');
            const data: { reply: string } = await response.json();
            setMessages((current) => [
                ...current,
                { role: 'assistant', content: data.reply },
            ]);
        } catch {
            setMessages((current) => [
                ...current,
                {
                    role: 'assistant',
                    content:
                        'Sorry, I could not respond just now. Please try again or contact your HR office.',
                },
            ]);
        } finally {
            setLoading(false);
        }
    }
    function submit(event: FormEvent) {
        event.preventDefault();
        void ask(input);
    }
    function keyDown(event: KeyboardEvent<HTMLTextAreaElement>) {
        if (
            event.key === 'Enter' &&
            !event.shiftKey &&
            !event.nativeEvent.isComposing
        ) {
            event.preventDefault();
            void ask(input);
        }
    }

    return (
        <div className="portfolio-assistant">
            <section
                id="hris-assistant"
                className="assistant-panel"
                data-state={open ? 'open' : 'closed'}
                aria-hidden={!open}
                inert={!open}
                role="dialog"
                aria-modal="false"
                aria-labelledby="hris-assistant-title"
                onKeyDown={(event) => {
                    if (event.key === 'Escape') close();
                }}
            >
                <header className="assistant-header">
                    <img
                        src="/images/clarin_logo.png"
                        alt=""
                        width="34"
                        height="34"
                        className="assistant-brand"
                    />
                    <div>
                        <h2 id="hris-assistant-title">Clarin HRIS assistant</h2>
                        <p>Explore your HRIS portal</p>
                    </div>
                    <button
                        type="button"
                        disabled={!messages.length || loading}
                        onClick={() => {
                            setMessages([]);
                            textarea.current?.focus();
                        }}
                        aria-label="Clear conversation"
                    >
                        <Trash2 size={17} />
                    </button>
                    <button
                        type="button"
                        onClick={close}
                        aria-label="Close assistant"
                    >
                        <X size={19} />
                    </button>
                </header>
                <div
                    ref={transcript}
                    className="assistant-transcript"
                    role="log"
                    aria-label="HRIS assistant conversation"
                    aria-live="polite"
                >
                    <div className="assistant-welcome">
                        <span
                            className="assistant-welcome-icon"
                            aria-hidden="true"
                        >
                            <Sparkles size={20} />
                        </span>
                        <p>
                            Hello! I can help you find your way around the
                            Clarin HRIS. What would you like to know?
                        </p>
                    </div>
                    {messages.length === 0 && (
                        <div
                            className="assistant-suggestions"
                            aria-label="Suggested questions"
                        >
                            {suggestions.map((question) => (
                                <button
                                    key={question}
                                    type="button"
                                    onClick={() => void ask(question)}
                                >
                                    {question}
                                    <ArrowUp size={14} aria-hidden="true" />
                                </button>
                            ))}
                        </div>
                    )}
                    {messages.map((message, index) => (
                        <div
                            key={index}
                            className={`assistant-message assistant-message-${message.role}`}
                        >
                            <span className="sr-only">
                                {message.role === 'user'
                                    ? 'You: '
                                    : 'Assistant: '}
                            </span>
                            {message.role === 'assistant'
                                ? message.content
                                      .replace(/^[ \t]*\*[ \t]+/gm, '- ')
                                      .replace(/\*/g, '')
                                : message.content}
                        </div>
                    ))}
                    {loading && (
                        <div className="assistant-message assistant-message-assistant">
                            <span
                                className="assistant-typing"
                                role="status"
                                aria-label="Assistant is replying"
                            >
                                <i />
                                <i />
                                <i />
                            </span>
                        </div>
                    )}
                </div>
                <footer className="assistant-composer">
                    <form onSubmit={submit}>
                        <label
                            className="sr-only"
                            htmlFor="hris-assistant-input"
                        >
                            Ask about the HRIS
                        </label>
                        <textarea
                            ref={textarea}
                            id="hris-assistant-input"
                            value={input}
                            onChange={(event) => setInput(event.target.value)}
                            onKeyDown={keyDown}
                            maxLength={500}
                            rows={2}
                            placeholder="Ask about the HRIS..."
                        />
                        <button
                            type="submit"
                            className="assistant-send"
                            disabled={loading || !input.trim()}
                            aria-label="Send message"
                        >
                            <ArrowUp size={18} />
                        </button>
                    </form>
                    <div className="assistant-input-meta">
                        <span>Enter to send | Shift+Enter for a new line</span>
                        <span>{input.length}/500</span>
                    </div>
                    <p className="assistant-privacy">
                        Please do not share personal or confidential
                        information.
                    </p>
                </footer>
            </section>
            <button
                ref={launcher}
                type="button"
                className="assistant-launcher"
                onClick={() => (open ? close() : setOpen(true))}
                aria-expanded={open}
                aria-controls="hris-assistant"
                aria-label={
                    open ? 'Close HRIS assistant' : 'Open HRIS assistant'
                }
            >
                {open ? <X size={23} /> : <MessageCircle size={24} />}
            </button>
        </div>
    );
}
