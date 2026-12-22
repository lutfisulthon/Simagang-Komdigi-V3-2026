{{-- Ilustrasi panel pendaftaran mitra: empat mahasiswa beralmamater merah, kuning gading, hijau, dan biru
     di depan gedung kampus. SVG sebaris supaya tiap bagian bisa dianimasikan (lihat .kg-* di mitra-register.css). --}}
<svg class="rg-kampus" viewBox="10 76 580 324" xmlns="http://www.w3.org/2000/svg" role="presentation" aria-hidden="true" focusable="false">
    <defs>
        <radialGradient id="kgGlow" cx="50%" cy="50%" r="50%">
            <stop offset="0" stop-color="#3b82f6" stop-opacity=".32"/>
            <stop offset="1" stop-color="#3b82f6" stop-opacity="0"/>
        </radialGradient>
        <linearGradient id="kgRed" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#d21f2a"/><stop offset="1" stop-color="#a8121c"/>
        </linearGradient>
        <linearGradient id="kgIvory" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#f6ebc4"/><stop offset="1" stop-color="#e4d08f"/>
        </linearGradient>
        <linearGradient id="kgGreen" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#22a35a"/><stop offset="1" stop-color="#157a41"/>
        </linearGradient>
        <linearGradient id="kgBlue" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#2f6fe4"/><stop offset="1" stop-color="#1a4fbf"/>
        </linearGradient>
    </defs>

    {{-- latar: pendar & awan tipis --}}
    <circle cx="300" cy="215" r="185" fill="url(#kgGlow)"/>
    <g class="kg-cloud" fill="#fff" opacity=".1">
        <rect x="40" y="128" width="92" height="22" rx="11"/><rect x="64" y="114" width="46" height="22" rx="11"/>
    </g>
    <g class="kg-cloud kg-cloud--b" fill="#fff" opacity=".08">
        <rect x="452" y="104" width="104" height="24" rx="12"/><rect x="480" y="90" width="50" height="22" rx="11"/>
    </g>

    {{-- gedung kampus --}}
    <g class="kg-building">
        <rect x="186" y="208" width="228" height="98" fill="#c3d4ec"/>
        <rect x="284" y="236" width="32" height="70" rx="3" fill="#8ea8d0"/>
        <g fill="#f2f6fc">
            <rect x="196" y="208" width="16" height="98"/><rect x="232" y="208" width="16" height="98"/><rect x="262" y="208" width="16" height="98"/>
            <rect x="322" y="208" width="16" height="98"/><rect x="352" y="208" width="16" height="98"/><rect x="388" y="208" width="16" height="98"/>
        </g>
        <g fill="#d3e0f2">
            <rect x="208" y="208" width="4" height="98"/><rect x="244" y="208" width="4" height="98"/><rect x="274" y="208" width="4" height="98"/>
            <rect x="334" y="208" width="4" height="98"/><rect x="364" y="208" width="4" height="98"/><rect x="400" y="208" width="4" height="98"/>
        </g>
        <rect x="176" y="194" width="248" height="16" rx="2" fill="#f5f8fd"/>
        <polygon points="170,196 300,130 430,196" fill="#e9f0fa" stroke="#2f6fd8" stroke-width="7" stroke-linejoin="round"/>
        <polygon points="206,189 300,148 394,189" fill="#d3e0f3"/>
        <circle cx="300" cy="172" r="9" fill="#2f6fd8" opacity=".55"/>
        <rect x="172" y="304" width="256" height="9" fill="#e3ebf7"/>
        <rect x="158" y="312" width="284" height="10" fill="#d2def0"/>
    </g>

    {{-- semak --}}
    <g fill="#1f7a4d">
        <circle cx="118" cy="318" r="36"/><circle cx="160" cy="300" r="30"/><circle cx="88" cy="346" r="32"/>
        <circle cx="482" cy="318" r="36"/><circle cx="440" cy="300" r="30"/><circle cx="512" cy="346" r="32"/>
    </g>
    <g fill="#2e9a63">
        <circle cx="110" cy="308" r="20"/><circle cx="156" cy="292" r="15"/><circle cx="476" cy="306" r="20"/><circle cx="444" cy="292" r="15"/>
    </g>

    {{-- Almamater merah, melambai --}}
    <g transform="translate(-50 80) scale(.8)">
        <g class="kg-fig kg-fig--a">
            <g class="kg-wave">
                <path d="M170 262 Q134 242 120 198" fill="none" stroke="#b8141e" stroke-width="27" stroke-linecap="round"/>
                <circle cx="117" cy="184" r="13" fill="#f2c39e"/>
            </g>
            <path d="M146 400 L149 302 Q152 252 192 238 L238 238 Q278 252 281 302 L284 400 Z" fill="url(#kgRed)"/>
            <polygon points="198,238 215,288 232,238" fill="#fff"/>
            <polygon points="192,238 213,292 204,302 181,250" fill="#8f0d16"/>
            <polygon points="238,238 217,292 226,302 249,250" fill="#8f0d16"/>
            <path d="M215 296 V400" stroke="#8f0d16" stroke-width="2"/>
            <circle cx="215" cy="322" r="4" fill="#6e0a10"/><circle cx="215" cy="352" r="4" fill="#6e0a10"/>
            <path d="M246 270 h13 v9 q0 8 -6.5 11 q-6.5 -3 -6.5 -11 Z" fill="#f4c430"/>
            <path d="M262 256 Q280 300 277 400" fill="none" stroke="#b8141e" stroke-width="25" stroke-linecap="round"/>
            <rect x="205" y="212" width="20" height="30" rx="7" fill="#e7b18c"/>
            <circle cx="182" cy="190" r="7" fill="#f2c39e"/><circle cx="248" cy="190" r="7" fill="#f2c39e"/>
            <circle cx="215" cy="186" r="33" fill="#f6cba6"/>
            <path d="M182 184 Q178 146 215 143 Q253 146 249 184 Q246 165 232 161 Q220 172 199 167 Q187 170 182 184 Z" fill="#1d2433"/>
            <path d="M200 178 q5 -3 10 0 M220 178 q5 -3 10 0" fill="none" stroke="#1d2433" stroke-width="2.6" stroke-linecap="round"/>
            <g class="kg-eyes" fill="#1d2433"><ellipse cx="205" cy="190" rx="3.3" ry="4.2"/><ellipse cx="225" cy="190" rx="3.3" ry="4.2"/></g>
            <circle cx="197" cy="201" r="5" fill="#f08f86" opacity=".45"/><circle cx="233" cy="201" r="5" fill="#f08f86" opacity=".45"/>
            <path d="M206 203 Q215 212 224 203" fill="none" stroke="#9a4a35" stroke-width="3" stroke-linecap="round"/>
        </g>
    </g>

    {{-- Almamater kuning gading, berhijab, memeluk buku --}}
    <g transform="translate(-60 80) scale(.8)">
        <g class="kg-fig kg-fig--b">
            <path d="M316 400 L319 304 Q322 254 362 240 L408 240 Q448 254 451 304 L454 400 Z" fill="url(#kgIvory)"/>
            <path d="M354 226 Q385 304 416 226 Z" fill="#2d4a8a"/>
            <polygon points="362,240 381,294 372,303 351,253" fill="#d6c27f"/>
            <polygon points="408,240 389,294 398,303 419,253" fill="#d6c27f"/>
            <circle cx="424" cy="282" r="6.5" fill="#1e40af"/><circle cx="424" cy="282" r="2.6" fill="#facc15"/>
            <path d="M337 258 Q320 300 350 328" fill="none" stroke="#ead9a0" stroke-width="25" stroke-linecap="round"/>
            <path d="M433 258 Q450 300 420 328" fill="none" stroke="#ead9a0" stroke-width="25" stroke-linecap="round"/>
            <rect x="350" y="304" width="70" height="52" rx="5" fill="#2563eb"/>
            <rect x="350" y="304" width="70" height="7" rx="3" fill="#dbeafe"/>
            <rect x="362" y="322" width="34" height="4" rx="2" fill="#93c5fd"/>
            <circle cx="351" cy="328" r="11" fill="#f2c39e"/><circle cx="419" cy="328" r="11" fill="#f2c39e"/>
            <path d="M346 198 Q344 150 385 147 Q426 150 424 198 Q426 234 402 248 L368 248 Q344 234 346 198 Z" fill="#2d4a8a"/>
            <path d="M353 214 Q361 240 385 246" fill="none" stroke="#3d61ad" stroke-width="3" stroke-linecap="round"/>
            <ellipse cx="385" cy="196" rx="25" ry="29" fill="#f6cba6"/>
            <path d="M357 184 Q385 158 413 184 Q402 172 385 171 Q368 172 357 184 Z" fill="#2d4a8a"/>
            <path d="M371 186 q5 -3 10 0 M389 186 q5 -3 10 0" fill="none" stroke="#3a2a22" stroke-width="2.4" stroke-linecap="round"/>
            <g class="kg-eyes kg-eyes--b" fill="#2a1f1a"><ellipse cx="376" cy="197" rx="3.1" ry="4"/><ellipse cx="394" cy="197" rx="3.1" ry="4"/></g>
            <circle cx="368" cy="207" r="4.6" fill="#f08f86" opacity=".45"/><circle cx="402" cy="207" r="4.6" fill="#f08f86" opacity=".45"/>
            <path d="M377 209 Q385 216 393 209" fill="none" stroke="#9a4a35" stroke-width="2.8" stroke-linecap="round"/>
        </g>
    </g>

    {{-- Almamater hijau, membawa map --}}
    <g transform="translate(132 80) scale(.8)">
        <g class="kg-fig kg-fig--c">
            <path d="M266 176 Q270 134 300 132 Q331 134 335 176 Q345 212 339 242 Q300 252 261 242 Q255 212 266 176 Z" fill="#3b2418"/>
                <path d="M231 400 L234 302 Q237 252 277 238 L323 238 Q363 252 366 302 L369 400 Z" fill="url(#kgGreen)"/>
            <polygon points="283,238 300,286 317,238" fill="#fff"/>
            <polygon points="277,238 298,292 289,302 266,250" fill="#106233"/>
            <polygon points="323,238 302,292 311,302 334,250" fill="#106233"/>
            <circle cx="338" cy="280" r="6" fill="#fde047"/><circle cx="338" cy="280" r="2.4" fill="#106233"/>
            <path d="M350 256 Q368 300 363 400" fill="none" stroke="#1b8c4c" stroke-width="25" stroke-linecap="round"/>
            <rect x="272" y="266" width="54" height="64" rx="5" fill="#f97316" transform="rotate(-9 299 298)"/>
            <rect x="278" y="274" width="34" height="5" rx="2.5" fill="#fed7aa" transform="rotate(-9 299 298)"/>
            <path d="M250 258 Q232 292 280 300" fill="none" stroke="#1b8c4c" stroke-width="25" stroke-linecap="round"/>
            <circle cx="284" cy="300" r="11" fill="#f2c39e"/>
            <rect x="290" y="212" width="20" height="30" rx="7" fill="#e7b18c"/>
            <circle cx="300" cy="188" r="31" fill="#f6cba6"/>
            <path d="M269 188 Q266 152 300 149 Q335 152 331 188 Q326 167 306 165 Q298 176 280 174 Q272 178 269 188 Z" fill="#3b2418"/>
            <path d="M285 182 q5 -3 10 0 M305 182 q5 -3 10 0" fill="none" stroke="#3b2418" stroke-width="2.4" stroke-linecap="round"/>
            <g class="kg-eyes kg-eyes--c" fill="#2a1f1a"><ellipse cx="290" cy="193" rx="3.1" ry="4"/><ellipse cx="310" cy="193" rx="3.1" ry="4"/></g>
            <circle cx="282" cy="203" r="4.6" fill="#f08f86" opacity=".45"/><circle cx="318" cy="203" r="4.6" fill="#f08f86" opacity=".45"/>
            <path d="M292 205 Q300 212 308 205" fill="none" stroke="#9a4a35" stroke-width="2.8" stroke-linecap="round"/>
        </g>
    </g>

    {{-- Almamater biru, berkacamata dan bertas ransel --}}
    <g transform="translate(258 80) scale(.8)">
        <g class="kg-fig kg-fig--d">
            <path d="M231 400 L234 302 Q237 252 277 238 L323 238 Q363 252 366 302 L369 400 Z" fill="url(#kgBlue)"/>
            <polygon points="283,238 300,286 317,238" fill="#fff"/>
            <polygon points="296,244 304,244 303,284 300,292 297,284" fill="#0f2a52"/>
            <polygon points="277,238 298,292 289,302 266,250" fill="#143f9e"/>
            <polygon points="323,238 302,292 311,302 334,250" fill="#143f9e"/>
            <path d="M268 246 Q261 300 265 400 M332 246 Q339 300 335 400" fill="none" stroke="#0f2a52" stroke-width="9" stroke-linecap="round"/>
            <path d="M250 258 Q233 300 237 400" fill="none" stroke="#2356c9" stroke-width="25" stroke-linecap="round"/>
            <path d="M350 258 Q367 300 363 400" fill="none" stroke="#2356c9" stroke-width="25" stroke-linecap="round"/>
            <rect x="290" y="212" width="20" height="30" rx="7" fill="#e7b18c"/>
            <circle cx="267" cy="190" r="7" fill="#f2c39e"/><circle cx="333" cy="190" r="7" fill="#f2c39e"/>
            <circle cx="300" cy="186" r="33" fill="#f6cba6"/>
            <path d="M267 184 Q263 146 300 143 Q339 146 334 184 Q331 163 314 160 Q300 152 284 162 Q271 168 267 184 Z" fill="#1d2433"/>
            <path d="M284 162 Q292 146 312 150 Q300 154 296 162 Z" fill="#2b3446"/>
            <g fill="none" stroke="#1d2433" stroke-width="2.6">
                <rect x="279" y="181" width="18" height="15" rx="6"/><rect x="303" y="181" width="18" height="15" rx="6"/>
                <path d="M297 187 h6"/>
            </g>
            <g class="kg-eyes kg-eyes--d" fill="#1d2433"><ellipse cx="288" cy="189" rx="2.7" ry="3.4"/><ellipse cx="312" cy="189" rx="2.7" ry="3.4"/></g>
            <circle cx="280" cy="203" r="5" fill="#f08f86" opacity=".4"/><circle cx="320" cy="203" r="5" fill="#f08f86" opacity=".4"/>
            <path d="M290 204 Q300 213 310 204" fill="none" stroke="#9a4a35" stroke-width="3" stroke-linecap="round"/>
        </g>
    </g>

</svg>
