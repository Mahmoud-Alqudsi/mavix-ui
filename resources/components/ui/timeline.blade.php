{{--
|--------------------------------------------------------------------------
| ui/timeline and ui/timeline-item — vertical timeline
|--------------------------------------------------------------------------
| timeline: ordered list <ol> of timeline-item elements.
| timeline-item props:
|   title    : event title
|   time     : visible timestamp text (e.g. "2 hours ago")
|   datetime : optional ISO value for the <time> element
|   variant  : neutral | brand | success | warning | danger
|   icon     : icon name from ui/icon (renders a dot when omitted)
| Default slot: event description. Flex layout follows RTL automatically.
| Example:
|   <x-ui.timeline>
|       <x-ui.timeline-item title="Order created" time="1 hour ago" variant="success" icon="check">Payment confirmed.</x-ui.timeline-item>
|   </x-ui.timeline>
--}}
<ol {{ $attributes->twClass('m-0 list-none p-0') }}>
    {{ $slot }}
</ol>
