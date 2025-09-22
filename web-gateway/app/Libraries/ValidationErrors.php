<?php

namespace App\Libraries;

class ValidationErrors
{
    private $errors = [];

    public function __construct(private string $prefix, private string $keyBase = 'model_validation.')
    {
    }

    public function add($column, $rawMessage, $params = null): self
    {
        $this->errors[$column] ?? ($this->errors[$column] = []);

        $params ?? ($params = []);

        if ($rawMessage[0] === '.') {
            $rawMessage = $this->prefix . $rawMessage;
        }
        $rawMessage = $this->keyBase . $rawMessage;

        $attributeKey = $this->keyBase . $this->prefix . '.attributes.' . $column;
        $params['attribute'] = $column;

        $this->errors[$column][] = $rawMessage;

        return $this;
    }

    public function addTranslated($column, $message): self
    {
        $this->errors[$column][] = $message;

        return $this;
    }

    public function merge(self $validationErrors): self
    {
        $errors = $validationErrors->all();
        foreach ($errors as $key => $value) {
            // merge with existing key if any.
            $this->errors[$key] = array_merge($this->errors[$key] ?? [], $value);
        }

        return $this;
    }

    public function reset()
    {
        $this->errors = [];
    }

    public function isEmpty()
    {
        return count($this->errors) === 0;
    }

    public function isAny()
    {
        return !$this->isEmpty();
    }

    public function all()
    {
        return $this->errors;
    }

    public function allMessages()
    {
        $result = [];

        foreach ($this->errors as $_column => $messages) {
            $result = array_merge($result, $messages);
        }

        return $result;
    }

    public function toSentence($separator = "\n")
    {
        return implode($separator, $this->allMessages());
    }
}
