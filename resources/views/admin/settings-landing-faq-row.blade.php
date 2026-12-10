@php
    $question = $item['question'] ?? '';
    $answer = $item['answer'] ?? '';
@endphp
<fieldset class="admin-landing-faq-row" data-landing-faq-row aria-label="سوال و پاسخ">
    <div class="field">
        <label for="landing-faq-question-{{ $index }}">سوال</label>
        <input type="text" id="landing-faq-question-{{ $index }}" name="faq[{{ $index }}][question]" value="{{ is_string($question) ? $question : '' }}" maxlength="160" required>
    </div>
    <div class="field">
        <label for="landing-faq-answer-{{ $index }}">پاسخ</label>
        <textarea id="landing-faq-answer-{{ $index }}" name="faq[{{ $index }}][answer]" rows="3" maxlength="3000" data-landing-editor required>{{ is_string($answer) ? $answer : '' }}</textarea>
    </div>
    <button type="button" class="btn btn-sm btn-danger" data-landing-faq-remove hidden>حذف سوال</button>
</fieldset>
