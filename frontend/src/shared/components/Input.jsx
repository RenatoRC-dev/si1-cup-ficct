export default function Input({
  label,
  error,
  hint,
  className = '',
  id,
  as = 'input',
  ...props
}) {
  const inputId = id || props.name
  const Control = as

  return (
    <label className={`field ${className}`.trim()} htmlFor={inputId}>
      {label && <span className="field__label">{label}</span>}
      <Control id={inputId} className="field__control" {...props} />
      {hint && !error && <span className="field__hint">{hint}</span>}
      {error && <span className="field__error">{error}</span>}
    </label>
  )
}
