A new form submission has been received from:

Form: {!! str_replace('_', ' ', $lead->form) !!}
Name: {!! $lead->name !!}
Email: {!! $lead->email !!}
Phone: {!! $lead->phone !!}
@if ($lead->isPropertyInquiry())
Bedrooms: {!! $lead->bedrooms !!}
Project: {!! $lead->project !!}
Budget: {!! $lead->budget !!}
Call Time: {!! $lead->call_time !!}
@else
Message: {!! $lead->message !!}
@if ($lead->city)
City: {!! $lead->city !!}
@endif
@if ($lead->visit_date)
Visit date: {!! $lead->visit_date->format('Y-m-d') !!}
@endif
@endif
Page: {!! $lead->page_url !!}
