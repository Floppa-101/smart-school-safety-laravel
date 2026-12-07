use std::collections::HashMap;

#[derive(Debug, Clone, PartialEq)]
pub enum JsonVal {
    Null,
    Bool(bool),
    Number(f64),
    String(String),
    Array(Vec<JsonVal>),
    Object(HashMap<String, JsonVal>),
}

impl JsonVal {
    pub fn as_str(&self) -> Option<&str> {
        if let JsonVal::String(s) = self {
            Some(s.as_str())
        } else {
            None
        }
    }

    pub fn as_f64(&self) -> Option<f64> {
        if let JsonVal::Number(n) = self {
            Some(*n)
        } else {
            None
        }
    }

    pub fn as_u32(&self) -> Option<u32> {
        self.as_f64().and_then(|n| {
            if n.is_finite() && n >= 0.0 && n <= u32::MAX as f64 {
                Some(n as u32)
            } else {
                None
            }
        })
    }

    pub fn as_i32(&self) -> Option<i32> {
        self.as_f64().and_then(|n| {
            if n.is_finite() && n >= i32::MIN as f64 && n <= i32::MAX as f64 {
                Some(n as i32)
            } else {
                None
            }
        })
    }

    pub fn as_bool(&self) -> Option<bool> {
        if let JsonVal::Bool(b) = self {
            Some(*b)
        } else {
            None
        }
    }

    pub fn as_array(&self) -> Option<&Vec<JsonVal>> {
        if let JsonVal::Array(a) = self {
            Some(a)
        } else {
            None
        }
    }

    pub fn as_object(&self) -> Option<&HashMap<String, JsonVal>> {
        if let JsonVal::Object(o) = self {
            Some(o)
        } else {
            None
        }
    }

    pub fn get(&self, key: &str) -> Option<&JsonVal> {
        if let JsonVal::Object(o) = self {
            o.get(key)
        } else {
            None
        }
    }
}

pub struct SimpleJsonParser<'a> {
    chars: Vec<char>,
    pos: usize,
    _marker: std::marker::PhantomData<&'a ()>,
}

impl<'a> SimpleJsonParser<'a> {
    pub fn parse(input: &str) -> Result<JsonVal, String> {
        let mut p = SimpleJsonParser {
            chars: input.trim_start_matches('\u{feff}').chars().collect(),
            pos: 0,
            _marker: std::marker::PhantomData,
        };
        p.skip_whitespace();
        let val = p.parse_value()?;
        p.skip_whitespace();
        if p.pos < p.chars.len() {
            return Err(format!("Unexpected trailing character '{}' at pos {}", p.chars[p.pos], p.pos));
        }
        Ok(val)
    }

    fn skip_whitespace(&mut self) {
        while self.pos < self.chars.len() && self.chars[self.pos].is_whitespace() {
            self.pos += 1;
        }
    }

    fn parse_value(&mut self) -> Result<JsonVal, String> {
        self.skip_whitespace();
        if self.pos >= self.chars.len() {
            return Err("Unexpected end of input".to_string());
        }

        match self.chars[self.pos] {
            '{' => self.parse_object(),
            '[' => self.parse_array(),
            '"' => self.parse_string(),
            't' | 'f' => self.parse_bool(),
            'n' => self.parse_null(),
            c if c == '-' || c.is_ascii_digit() => self.parse_number(),
            other => Err(format!("Unexpected character '{}' at pos {}", other, self.pos)),
        }
    }

    fn parse_object(&mut self) -> Result<JsonVal, String> {
        self.pos += 1;
        let mut map = HashMap::new();
        self.skip_whitespace();

        if self.pos < self.chars.len() && self.chars[self.pos] == '}' {
            self.pos += 1;
            return Ok(JsonVal::Object(map));
        }

        loop {
            self.skip_whitespace();
            let key = match self.parse_value()? {
                JsonVal::String(s) => s,
                _ => return Err("Object key must be string".to_string()),
            };

            self.skip_whitespace();
            if self.pos >= self.chars.len() || self.chars[self.pos] != ':' {
                return Err("Expected ':' after object key".to_string());
            }
            self.pos += 1;

            let value = self.parse_value()?;
            map.insert(key, value);

            self.skip_whitespace();
            if self.pos >= self.chars.len() {
                return Err("Unclosed object".to_string());
            }

            if self.chars[self.pos] == '}' {
                self.pos += 1;
                break;
            } else if self.chars[self.pos] == ',' {
                self.pos += 1;
            } else {
                return Err(format!("Expected ',' or '}}' at pos {}", self.pos));
            }
        }

        Ok(JsonVal::Object(map))
    }

    fn parse_array(&mut self) -> Result<JsonVal, String> {
        self.pos += 1;
        let mut list = Vec::new();
        self.skip_whitespace();

        if self.pos < self.chars.len() && self.chars[self.pos] == ']' {
            self.pos += 1;
            return Ok(JsonVal::Array(list));
        }

        loop {
            let val = self.parse_value()?;
            list.push(val);

            self.skip_whitespace();
            if self.pos >= self.chars.len() {
                return Err("Unclosed array".to_string());
            }

            if self.chars[self.pos] == ']' {
                self.pos += 1;
                break;
            } else if self.chars[self.pos] == ',' {
                self.pos += 1;
            } else {
                return Err(format!("Expected ',' or ']' at pos {}", self.pos));
            }
        }

        Ok(JsonVal::Array(list))
    }

    fn parse_string(&mut self) -> Result<JsonVal, String> {
        self.pos += 1;
        let mut s = String::new();

        while self.pos < self.chars.len() {
            let c = self.chars[self.pos];
            if c == '"' {
                self.pos += 1;
                return Ok(JsonVal::String(s));
            } else if c == '\\' {
                self.pos += 1;
                if self.pos >= self.chars.len() {
                    return Err("Escape sequence cut short".to_string());
                }
                match self.chars[self.pos] {
                    '"' => s.push('"'),
                    '\\' => s.push('\\'),
                    '/' => s.push('/'),
                    'b' => s.push('\x08'),
                    'f' => s.push('\x0C'),
                    'n' => s.push('\n'),
                    'r' => s.push('\r'),
                    't' => s.push('\t'),
                    other => s.push(other),
                }
            } else {
                s.push(c);
            }
            self.pos += 1;
        }

        Err("Unterminated string".to_string())
    }

    fn parse_number(&mut self) -> Result<JsonVal, String> {
        let start = self.pos;
        while self.pos < self.chars.len() {
            let c = self.chars[self.pos];
            if c.is_ascii_digit() || c == '.' || c == '-' || c == '+' || c == 'e' || c == 'E' {
                self.pos += 1;
            } else {
                break;
            }
        }

        let num_str: String = self.chars[start..self.pos].iter().collect();
        let val: f64 = num_str.parse().map_err(|e| format!("Invalid number '{}': {}", num_str, e))?;
        if !val.is_finite() {
            return Err(format!("Non-finite number '{}'", num_str));
        }
        Ok(JsonVal::Number(val))
    }

    fn parse_bool(&mut self) -> Result<JsonVal, String> {
        if self.chars[self.pos..].starts_with(&['t', 'r', 'u', 'e']) {
            self.pos += 4;
            Ok(JsonVal::Bool(true))
        } else if self.chars[self.pos..].starts_with(&['f', 'a', 'l', 's', 'e']) {
            self.pos += 5;
            Ok(JsonVal::Bool(false))
        } else {
            Err("Expected boolean".to_string())
        }
    }

    fn parse_null(&mut self) -> Result<JsonVal, String> {
        if self.chars[self.pos..].starts_with(&['n', 'u', 'l', 'l']) {
            self.pos += 4;
            Ok(JsonVal::Null)
        } else {
            Err("Expected null".to_string())
        }
    }
}
