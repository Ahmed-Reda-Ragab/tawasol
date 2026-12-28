{{--
    A small drawing of a website theme for the marketing pages, in that theme's own
    colours. Decorative: the theme's name and description sit next to it.
--}}
@props(['theme'])

<div {{ $attributes->class(['relative aspect-[4/3] overflow-hidden']) }} aria-hidden="true">
    @switch($theme)
        @case('modern')
            <div class="absolute inset-0 bg-[#09090f]">
                <div class="absolute -top-10 end-6 size-32 rounded-full bg-[#8457ea]/40 blur-3xl"></div>
                <div class="absolute -bottom-12 start-4 size-28 rounded-full bg-[#22d3ee]/20 blur-3xl"></div>
                <div class="relative mx-4 mt-4 flex items-center justify-between rounded-full border border-white/10 bg-white/5 px-3 py-1.5">
                    <span class="h-1.5 w-10 rounded-full bg-white/80"></span>
                    <span class="h-3 w-8 rounded-full bg-white"></span>
                </div>
                <div class="relative flex items-center gap-4 px-6 pt-7">
                    <div class="flex flex-1 flex-col gap-2">
                        <span class="h-3 w-24 rounded-full bg-white"></span>
                        <span class="h-3 w-16 rounded-full bg-white"></span>
                        <span class="mt-1 h-1.5 w-20 rounded-full bg-white/40"></span>
                        <span class="mt-2 h-4 w-16 rounded-full bg-linear-to-r from-[#8457ea] to-[#22d3ee]"></span>
                    </div>
                    <div class="h-20 w-16 rounded-xl border border-[#8457ea]/70 bg-[#14141f] shadow-[0_0_24px_rgba(132,87,234,0.55)]"></div>
                </div>
                <div class="relative mt-6 grid grid-cols-3 gap-2 px-6">
                    @foreach (range(1, 3) as $card)
                        <span class="h-8 rounded-lg border border-white/10 bg-[#14141f]"></span>
                    @endforeach
                </div>
            </div>
            @break

        @case('executive')
            <div class="absolute inset-0 border-t-4 border-[#1e3a5f] bg-[#fbf8f3]">
                <div class="flex items-center justify-between border-b border-[#e6dfd2] px-5 py-3">
                    <span class="font-serif text-sm font-bold text-[#1e3a5f]">Aa</span>
                    <span class="flex gap-2">
                        <span class="h-1 w-6 rounded-full bg-[#1e3a5f]/40"></span>
                        <span class="h-1 w-6 rounded-full bg-[#1e3a5f]/40"></span>
                    </span>
                </div>
                <div class="flex items-center gap-5 px-6 pt-6">
                    <div class="flex flex-1 flex-col gap-2">
                        <span class="h-px w-8 bg-[#a8843f]"></span>
                        <span class="h-3 w-24 rounded-sm bg-[#1e3a5f]"></span>
                        <span class="h-1.5 w-20 rounded-full bg-[#66707a]/50"></span>
                        <span class="mt-2 h-4 w-16 rounded-sm bg-[#1e3a5f]"></span>
                    </div>
                    <div class="relative h-20 w-16">
                        <span class="absolute inset-0 translate-x-1.5 translate-y-1.5 border border-[#a8843f] rtl:-translate-x-1.5"></span>
                        <span class="absolute inset-0 bg-white shadow-md"></span>
                    </div>
                </div>
                <div class="mt-6 flex items-center justify-center gap-2">
                    <span class="h-px w-8 bg-[#a8843f]/60"></span>
                    <span class="size-1.5 rotate-45 bg-[#a8843f]"></span>
                    <span class="h-px w-8 bg-[#a8843f]/60"></span>
                </div>
            </div>
            @break

        @case('vcard')
            <div class="absolute inset-0 bg-[#e9eef6]">
                <div class="absolute inset-x-0 top-0 h-2/5 bg-linear-to-br from-[#2563eb] to-[#d96413]"></div>
                <div class="relative grid h-full grid-cols-5 gap-2.5 p-4">
                    <div class="col-span-2 flex flex-col items-center gap-2 self-start rounded-xl bg-white p-3 shadow-lg">
                        <span class="size-9 rounded-full bg-[#2563eb]/15 ring-2 ring-white"></span>
                        <span class="h-1.5 w-14 rounded-full bg-[#0f172a]"></span>
                        <span class="h-1 w-10 rounded-full bg-[#5d6b81]/50"></span>
                        <span class="mt-1 h-3 w-full rounded-full bg-[#2563eb]"></span>
                    </div>
                    <div class="col-span-3 flex flex-col gap-2 self-start rounded-xl bg-white p-3 shadow-lg">
                        <div class="flex gap-2 border-b border-[#e2e8f0] pb-1.5">
                            <span class="h-1.5 w-6 rounded-full bg-[#2563eb]"></span>
                            <span class="h-1.5 w-6 rounded-full bg-[#5d6b81]/40"></span>
                            <span class="h-1.5 w-6 rounded-full bg-[#5d6b81]/40"></span>
                        </div>
                        <span class="h-2 w-12 rounded-full bg-[#0f172a]"></span>
                        <span class="h-0.5 w-5 rounded-full bg-[#d96413]"></span>
                        <span class="h-1 w-full rounded-full bg-[#5d6b81]/30"></span>
                        <span class="h-1 w-4/5 rounded-full bg-[#5d6b81]/30"></span>
                    </div>
                </div>
            </div>
            @break

        @case('tech')
            <div class="absolute inset-0 bg-white">
                <div class="h-2 bg-[#0a1a38]"></div>
                <div class="flex items-center justify-between border-b border-[#d9e2ee] px-4 py-2">
                    <span class="flex items-center gap-1.5">
                        <span class="size-2.5 rounded-sm bg-linear-to-br from-[#1f63e6] to-[#0a8fb0]"></span>
                        <span class="h-1.5 w-8 rounded-full bg-[#0a1a38]"></span>
                    </span>
                    <span class="h-3 w-10 rounded-sm bg-[#1f63e6]"></span>
                </div>
                <div class="relative h-[52%] overflow-hidden bg-[#0a1a38] [clip-path:polygon(0_0,100%_0,100%_80%,0_100%)] rtl:[clip-path:polygon(0_0,100%_0,100%_100%,0_80%)]">
                    <div class="absolute -top-8 end-2 size-24 rounded-full bg-[#1f63e6]/40 blur-2xl"></div>
                    <div class="relative flex items-center gap-4 px-5 pt-4">
                        <div class="flex flex-1 flex-col gap-1.5">
                            <span class="h-1.5 w-12 rounded-full bg-[#0a8fb0]"></span>
                            <span class="h-2.5 w-24 rounded-sm bg-white"></span>
                            <span class="h-2.5 w-16 rounded-sm bg-white"></span>
                            <span class="mt-1.5 h-3 w-12 rounded-sm bg-[#1f63e6]"></span>
                        </div>
                        <div class="relative h-14 w-20">
                            <span class="absolute -end-1.5 -top-1.5 h-8 w-10 bg-[radial-gradient(#0a8fb0_1px,transparent_1.5px)] bg-[size:5px_5px]"></span>
                            <span class="absolute inset-0 rounded-sm bg-[#22345c] ring-1 ring-white/20"></span>
                            <span class="absolute -bottom-1.5 -start-2 h-3.5 w-12 rounded-sm bg-white shadow"></span>
                        </div>
                    </div>
                </div>
                <div class="relative -mt-5 grid grid-cols-3 gap-2 px-5">
                    @foreach (range(1, 3) as $card)
                        <span class="flex h-10 flex-col gap-1 rounded-sm border border-[#d9e2ee] bg-[#f0f5fb] p-1.5 shadow-sm">
                            <span class="size-2.5 rounded-full bg-[#1f63e6]/25"></span>
                            <span class="h-1 w-8 rounded-full bg-[#0a1a38]/60"></span>
                        </span>
                    @endforeach
                </div>
            </div>
            @break

        @default
            <div class="absolute inset-0 bg-white">
                <div class="flex items-center justify-between border-b border-[#e7e5e4] px-5 py-3">
                    <span class="h-1.5 w-10 rounded-full bg-[#1c1917]"></span>
                    <span class="flex gap-2">
                        <span class="h-1 w-5 rounded-full bg-[#6b6560]/40"></span>
                        <span class="h-1 w-5 rounded-full bg-[#6b6560]/40"></span>
                        <span class="h-1 w-5 rounded-full bg-[#6b6560]/40"></span>
                    </span>
                </div>
                <div class="flex flex-col items-center gap-2 pt-6">
                    <span class="size-10 rounded-full bg-[#0f766e]/10 ring-1 ring-[#e7e5e4]"></span>
                    <span class="mt-1 h-3 w-24 rounded-full bg-[#1c1917]"></span>
                    <span class="h-1.5 w-20 rounded-full bg-[#6b6560]/50"></span>
                    <span class="mt-2 h-4 w-16 rounded-full bg-[#0f766e]"></span>
                </div>
                <div class="mx-6 mt-6 grid grid-cols-3 gap-3 border-t border-[#e7e5e4] pt-3">
                    <span class="h-1.5 rounded-full bg-[#1c1917]/70"></span>
                    <span class="col-span-2 h-1.5 rounded-full bg-[#6b6560]/30"></span>
                </div>
            </div>
    @endswitch
</div>
