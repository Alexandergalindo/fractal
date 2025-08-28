<div>
    
    <div style="display: flex; flex-direction: column; height: 500px; background: #0f172a;  box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5); overflow: hidden; position: relative;">
        <!-- Efecto de partículas en el fondo -->
        <div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: 
            radial-gradient(circle at 20% 20%, rgba(56, 189, 248, 0.1) 0%, transparent 50%),
            radial-gradient(circle at 80% 80%, rgba(99, 102, 241, 0.1) 0%, transparent 50%);"></div>

        <!-- Header del Chat -->
        <div style="background: rgba(15, 23, 42, 0.8); padding: 20px; backdrop-filter: blur(10px); border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; gap: 15px; position: relative;">
            <div style="position: relative;">
                <div style="width: 45px; height: 45px; background: linear-gradient(45deg, #6366f1, #3b82f6); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 1.2em;">
                    @if($client = \App\Models\Cliente::find($clientId))
                        {{ strtoupper(substr($client->nombre_completo, 0, 1)) }}
                    @endif
                </div>
                <div style="position: absolute; bottom: -3px; right: -3px; width: 12px; height: 12px; background: #22c55e; border-radius: 50%; border: 2px solid #0f172a;"></div>
            </div>
            <div>
                <h3 style="color: white; margin: 0; font-size: 1.3em; font-weight: 600; letter-spacing: 0.5px;">
                    {{ $client->nombre_completo ?? 'Cliente' }}
                </h3>
                <p style="color: #94a3b8; margin: 0; font-size: 0.9em; display: flex; align-items: center; gap: 8px;">
                    <span style="display: inline-block; width: 8px; height: 8px; background: #22c55e; border-radius: 50%; animation: pulse 1.5s infinite;"></span>
                    <span>Activo ahora</span>
                </p>
            </div>
        </div>

        <!-- Área de Mensajes -->
        <div id="messages-container"
             wire:poll.2000ms="loadMessages"
             style="flex: 1; overflow-y: auto; padding: 15px; display: flex; flex-direction: column; gap: 10px; position: relative;">
            @foreach($this->chatMessages as $message)
                <div style="display: flex; justify-content: {{ $message->user_id == auth()->id() ? 'flex-end' : 'flex-start' }}; animation: messageIn 0.4s cubic-bezier(0.18, 0.89, 0.32, 1.28);">
                    <div style="max-width: 80%; position: relative;">
                        <div style="background: {{ $message->user_id == auth()->id() ? 'linear-gradient(135deg, #3b82f6, #6366f1)' : 'rgba(255,255,255,0.05)' }};
                            color: {{ $message->user_id == auth()->id() ? 'white' : '#e2e8f0' }};
                            padding: 5px 20px;
                            border-radius: 18px;
                            backdrop-filter: blur(10px);
                            box-shadow: {{ $message->user_id == auth()->id() ? '0 10px 20px -5px rgba(59, 130, 246, 0.3)' : '0 10px 20px -5px rgba(0,0,0,0.2)' }};
                            transform-origin: {{ $message->user_id == auth()->id() ? 'bottom right' : 'bottom left' }};
                            transition: all 0.3s ease;
                            position: relative;
                            border: {{ $message->user_id != auth()->id() ? '1px solid rgba(255,255,255,0.1)' : 'none' }};">
                            
                            <!-- Efecto de brillo sutil -->
                            <div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; 
                                background: linear-gradient(120deg, rgba(255,255,255,{{ $message->user_id == auth()->id() ? '0.08' : '0.03' }}) 0%, transparent 50%);
                                pointer-events: none; border-radius: inherit;"></div>
                            
                            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 8px;">
                                @if($message->user_id != auth()->id())
                                    <span style="font-weight: 500; font-size: 0.95em; color: {{ $message->user_id == auth()->id() ? '#bfdbfe' : '#94a3b8' }};">
                                        {{ $message->user->name ?? 'Sistema' }}
                                    </span>
                                @endif
                                <span style="font-size: 0.8em; color: {{ $message->user_id == auth()->id() ? 'rgba(255,255,255,0.7)' : 'rgba(255,255,255,0.5)' }};">
                                    {{ $message->created_at->format('H:i') }}
                                </span>
                                @if($message->user_id == auth()->id())
                                    {{-- Indicador de lectura para el emisor --}}
                                    <span style="font-size: 0.8em; color: rgba(255,255,255,0.5); margin-left: 8px;">
                                        @if($message->read_at)
                                            ✓✓ Leído
                                        @else
                                            ✓ Enviado
                                        @endif
                                    </span>
                                @endif
                            </div>
                            <p style="margin: 0; word-break: break-word; line-height: 1.5; position: relative; font-size:15px;">
                                {{ $message->message }}
                            </p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Área de Escritura -->
        <div style="background: rgba(15, 23, 42, 0.8);  backdrop-filter: blur(10px); border-top: 1px solid rgba(255,255,255,0.1); position: relative;">
            <form wire:submit.prevent="sendMessage" style="display: flex; gap: 15px; align-items: center;">
                <div style="flex: 1; position: relative;">
                    <input 
                        type="text" 
                        wire:model.debounce.300ms="messageText"
                        placeholder="Escribe un mensaje..."
                        style="width: 100%;
                        padding: 14px 20px;
                        background: rgba(255,255,255,0.05);
                        border: 1px solid rgba(255,255,255,0.1);
                        border-radius: 30px;
                        color: white;
                        font-size: 1em;
                        transition: all 0.3s ease;
                        outline: none;
                        padding-right: 60px;
                        margin-bottom: 10px;"
                        x-on:keydown.enter.prevent="$wire.sendMessage()"
                    >
                    <div style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); display: flex; gap: 8px;">
                         <button 
                            type="submit"
                            style="width: 30px; height: 30px; background: linear-gradient(135deg, #3b82f6, #6366f1); color: white; border: none; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease; position: relative; overflow: hidden;"
                            wire:loading.attr="disabled"
                            wire:target="sendMessage"
                        >
                            <div style="position: relative; z-index: 1;">
                                <div wire:loading.remove wire:target="sendMessage" style="transform: translateX(2px);">
                                    <svg style="width: 15px; height: 15px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                                    </svg>
                                </div>
                                <div wire:loading wire:target="sendMessage">
                                    <svg style="animation: spin 1s linear infinite; width: 24px; height: 24px;" viewBox="0 0 24 24">
                                        <path fill="currentColor" d="M12,4V2A10,10 0 0,0 2,12H4A8,8 0 0,1 12,4Z"/>
                                    </svg>
                                </div>
                            </div>
                            <div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: linear-gradient(135deg, rgba(255,255,255,0.2), transparent); pointer-events: none;"></div>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <style>
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.3; }
            100% { opacity: 1; }
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        @keyframes messageIn {
            from { 
                opacity: 0;
                transform: translateY(20px) scale(0.95);
            }
            to { 
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        #messages-container::-webkit-scrollbar {
            width: 8px;
        }
        #messages-container::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.05);
            border-radius: 4px;
        }
        #messages-container::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.2);
            border-radius: 4px;
        }
        #messages-container::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,0.3);
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px -5px rgba(59, 130, 246, 0.4);
        }

        input:focus {
            background: rgba(255,255,255,0.08) !important;
            border-color: rgba(59, 130, 246, 0.5) !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
        }

        div[id^='messages-container'] > div:hover {
            transform: scale(1.02);
        }
    </style>
</div>
